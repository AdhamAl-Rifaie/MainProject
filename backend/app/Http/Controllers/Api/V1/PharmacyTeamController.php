<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pharmacies\Actions\InvitePharmacyStaff;
use App\Domain\Pharmacies\Actions\ManagePharmacyStaff;
use App\Domain\Pharmacies\Models\TeamActivity;
use App\Domain\Pharmacies\Queries\PharmacyDirectory;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\AccountEmailRequest;
use App\Http\Requests\Pharmacies\InvitePharmacyMemberRequest;
use App\Http\Resources\AccountResource;
use App\Http\Resources\TeamActivityResource;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PharmacyTeamController extends Controller
{
    public function index(Request $request, PharmacyDirectory $directory, PharmacyAccess $access): AnonymousResourceCollection
    {
        return AccountResource::collection($directory->ownerTeam(
            $request->user(), $request->header('X-Pharmacy-ID'), $access,
        ));
    }

    public function appoint(AccountEmailRequest $request, ManagePharmacyStaff $team): Response
    {
        $team->appointMember($request->user(), $request->header('X-Pharmacy-ID'), $request->validated('email'), User::ROLE_ADMIN);

        return response()->noContent();
    }

    public function appointStaff(AccountEmailRequest $request, ManagePharmacyStaff $team): Response
    {
        $team->appointMember($request->user(), $request->header('X-Pharmacy-ID'), $request->validated('email'), User::ROLE_STAFF);

        return response()->noContent();
    }

    public function remove(Request $request, int $managerId, ManagePharmacyStaff $team): Response
    {
        $team->removeManager($request->user(), $request->header('X-Pharmacy-ID'), $managerId);

        return response()->noContent();
    }

    public function removeStaff(Request $request, int $staffId, ManagePharmacyStaff $team): Response
    {
        $team->removeStaff($request->user(), $request->header('X-Pharmacy-ID'), $staffId);

        return response()->noContent();
    }

    public function invite(InvitePharmacyMemberRequest $request, InvitePharmacyStaff $invite): Response
    {
        $invite->send(
            $request->user(), $request->header('X-Pharmacy-ID'), $request->validated('email'),
            $request->validated('role', User::ROLE_STAFF),
        );

        return response()->noContent();
    }

    public function activity(Request $request, PharmacyAccess $access): AnonymousResourceCollection
    {
        $pharmacy = $access->resolve($request->user(), $request->header('X-Pharmacy-ID'), [User::ROLE_OWNER], activeOnly: false);

        return $this->history($pharmacy);
    }

    public function platformActivity(Pharmacy $pharmacy): AnonymousResourceCollection
    {
        Gate::authorize('manage-pharmacies');

        return $this->history($pharmacy);
    }

    private function history(Pharmacy $pharmacy): AnonymousResourceCollection
    {
        return TeamActivityResource::collection(TeamActivity::where('pharmacy_id', $pharmacy->id)
            ->with(['actor:id,name', 'member:id,name'])->latest('id')->paginate(20));
    }
}
