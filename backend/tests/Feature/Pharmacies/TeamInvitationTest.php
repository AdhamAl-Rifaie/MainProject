<?php

namespace Tests\Feature\Pharmacies;

use App\Domain\Pharmacies\Models\TeamActivity;
use App\Domain\Pharmacies\Notifications\JoinPharmacyTeam;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TeamInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_owner_can_invite_and_the_new_account_has_branch_scoped_access(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $pharmacy = Pharmacy::factory()->create(['status' => Pharmacy::ACTIVE, 'platform_verified_at' => now()]);
        $pharmacy->users()->attach($owner, ['role' => User::ROLE_OWNER]);
        $outside = Pharmacy::factory()->create();
        $headers = ['X-Pharmacy-ID' => (string) $pharmacy->id];
        $email = 'invited@example.test';
        $endpoint = '/api/v1/pharmacy/team/invitations';

        $this->actingAs(User::factory()->create(), 'sanctum')->postJson($endpoint, ['email' => $email], $headers)->assertForbidden();
        $this->actingAs($owner, 'sanctum')->postJson($endpoint, ['email' => $email], ['X-Pharmacy-ID' => (string) $outside->id])->assertForbidden();
        $this->postJson($endpoint, ['email' => 'bad address'], $headers)->assertUnprocessable();
        $this->postJson($endpoint, ['email' => $email], $headers)->assertNoContent();
        $first = $this->invitationLinks($email)[0];
        $this->postJson($endpoint, ['email' => $email], $headers)->assertNoContent();
        $link = $this->invitationLinks($email)[1];
        $this->get($first)->assertStatus(410);
        $this->get($link.'&tampered=1')->assertForbidden();
        $this->get($link)->assertOk()->assertSee($pharmacy->name);
        $this->postJson($link, ['name' => 'Staff'])->assertUnprocessable();
        $this->post($link, [
            'name' => 'Staff',
            'password' => 'staff-password-123',
            'password_confirmation' => 'staff-password-123',
            'role' => User::ROLE_DEVELOPER,
        ])->assertOk();
        $this->post($link)->assertStatus(410);
        $member = User::where('email', $email)->sole();
        $this->assertNotNull($member->email_verified_at);
        $this->assertSame(User::ROLE_STAFF, $member->role);
        $this->assertDatabaseHas('pharmacy_memberships', ['pharmacy_id' => $pharmacy->id, 'user_id' => $member->id]);

        $this->actingAs($member, 'sanctum')->getJson('/api/v1/pharmacy/team/activity', $headers)->assertForbidden();
        $this->getJson('/api/v1/pharmacy/listings', $headers)->assertOk();
        $this->actingAs($owner, 'sanctum')->deleteJson('/api/v1/pharmacy/team/staff/'.$member->id, [], $headers)->assertNoContent();
        $this->getJson('/api/v1/pharmacy/team/activity', $headers)->assertOk()
            ->assertJsonPath('data.0.action', 'removed')->assertJsonPath('data.0.member_name', 'Staff')
            ->assertJsonPath('data.1.action', 'accepted');
        $this->actingAs($member, 'sanctum')->getJson('/api/v1/pharmacy/listings', $headers)->assertForbidden();
    }

    public function test_owner_revocation_stops_pending_invites_and_assignment_changes_are_audited(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $developer = User::factory()->create(['role' => User::ROLE_DEVELOPER]);
        $pharmacy = Pharmacy::factory()->create();
        $pharmacy->users()->attach($owner, ['role' => User::ROLE_OWNER]);
        $headers = ['X-Pharmacy-ID' => (string) $pharmacy->id];
        $this->actingAs($owner, 'sanctum')->postJson('/api/v1/pharmacy/team/invitations', ['email' => $member->email], $headers)->assertNoContent();
        $link = $this->invitationLinks($member->email)[0];
        $root = '/api/v1/developer/pharmacies/'.$pharmacy->id.'/staff';
        $this->actingAs($developer, 'sanctum')->deleteJson($root.'/'.$owner->id)->assertNoContent();
        $this->post($link)->assertStatus(410);
        $payload = ['user_id' => $member->id, 'role' => User::ROLE_ADMIN];
        $this->putJson($root, $payload)->assertOk();
        $this->putJson($root, $payload)->assertOk();
        $this->patchJson($root.'/'.$member->id.'/status', ['suspended' => true])->assertOk();
        $this->patchJson($root.'/'.$member->id.'/status', ['suspended' => false])->assertOk();
        $this->assertSame(1, TeamActivity::where('member_id', $member->id)->where('action', 'assigned')->count());
        $this->getJson('/api/v1/developer/pharmacies/'.$pharmacy->id.'/team-activity')
            ->assertOk()->assertJsonPath('data.0.action', 'enabled')->assertJsonPath('data.1.action', 'suspended');
    }

    public function test_owner_can_invite_a_manager_without_granting_any_platform_role(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $branch = Pharmacy::factory()->create();
        $branch->users()->attach($owner, ['role' => User::ROLE_OWNER]);
        $email = 'manager@example.test';
        $headers = ['X-Pharmacy-ID' => (string) $branch->id];
        $this->actingAs($owner, 'sanctum');
        $this->postJson('/api/v1/pharmacy/team/invitations', ['email' => $email, 'role' => User::ROLE_OWNER], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->postJson('/api/v1/pharmacy/team/invitations', ['email' => $email, 'role' => User::ROLE_ADMIN], $headers)
            ->assertNoContent();
        $link = $this->invitationLinks($email)[0];
        $this->get($link)->assertOk()->assertSee('مدير الصيدلية');
        $this->post($link, [
            'name' => 'Invited manager', 'password' => 'manager-password-123',
            'password_confirmation' => 'manager-password-123',
        ])->assertOk();
        $manager = User::where('email', $email)->sole();
        $this->assertSame(User::ROLE_STAFF, $manager->role);
        $this->assertDatabaseHas('pharmacy_memberships', [
            'pharmacy_id' => $branch->id, 'user_id' => $manager->id, 'role' => User::ROLE_ADMIN,
        ]);
        $this->actingAs($manager, 'sanctum')->getJson('/api/v1/admin/pharmacies')->assertForbidden();
    }

    private function invitationLinks(string $email): array
    {
        $links = [];
        Notification::assertSentOnDemand(JoinPharmacyTeam::class, function (JoinPharmacyTeam $mail, array $channels, AnonymousNotifiable $recipient) use (&$links, $email) {
            if ($recipient->routeNotificationFor('mail') === $email) {
                $links[] = $mail->link;
            }

            return true;
        });

        return $links;
    }
}
