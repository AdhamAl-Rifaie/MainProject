<?php

namespace App\Http\Controllers\Web;

use App\Domain\Pharmacies\Actions\ManagePharmacyStaff;
use App\Domain\Pharmacies\Actions\PharmacyLifecycle;
use App\Domain\Pharmacies\Queries\PharmacyDirectory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacies\AssignPharmacyStaffRequest;
use App\Http\Requests\Pharmacies\ChangePharmacyStaffStatusRequest;
use App\Http\Requests\Pharmacies\ChangePharmacyStatusRequest;
use App\Http\Requests\Pharmacies\FindPharmacyStaffCandidateRequest;
use App\Http\Requests\Pharmacies\StorePharmacyRequest;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PharmacyManagementController extends Controller
{
    public function __construct(
        private PharmacyLifecycle $lifecycle,
        private ManagePharmacyStaff $staffManagement,
        private PharmacyDirectory $directory,
    ) {}

    public function store(StorePharmacyRequest $request): RedirectResponse
    {
        $this->lifecycle->create($request->user(), $request->validated());

        return back()->with('status', 'Pharmacy added. An assigned owner can now confirm it.');
    }

    public function destroy(Request $request, Pharmacy $pharmacy): RedirectResponse
    {
        $this->lifecycle->archive($request->user(), $pharmacy);

        return to_route('dashboard')->with('status', 'Pharmacy removed.');
    }

    public function changeStatus(ChangePharmacyStatusRequest $request, Pharmacy $pharmacy): RedirectResponse
    {
        $this->lifecycle->changeStatus($request->user(), $pharmacy, $request->validated('status'));

        return back()->with('status', 'Pharmacy status updated.');
    }

    public function confirm(Request $request, Pharmacy $pharmacy): RedirectResponse
    {
        $this->lifecycle->confirm($request->user(), $pharmacy);

        return back()->with('status', 'Pharmacy confirmed.');
    }

    public function assign(AssignPharmacyStaffRequest $request, Pharmacy $pharmacy): RedirectResponse
    {
        $this->staffManagement->assign(
            $request->user(), $pharmacy, (int) $request->validated('user_id'), $request->validated('role'),
        );

        return back()->with('status', 'Staff assignment saved.');
    }

    public function unassign(Request $request, Pharmacy $pharmacy, User $user): RedirectResponse
    {
        $this->staffManagement->unassign($request->user(), $pharmacy, $user);

        return back()->with('status', 'Staff assignment removed.');
    }

    public function changeStaffStatus(ChangePharmacyStaffStatusRequest $request, Pharmacy $pharmacy, User $user): RedirectResponse
    {
        $this->staffManagement->changeStaffStatus($request->user(), $pharmacy, $user, $request->boolean('suspended'));

        return back()->with('status', 'Staff account status updated.');
    }

    public function enableStaff(Request $request, User $user): RedirectResponse
    {
        $this->staffManagement->enable($request->user(), $user);

        return back()->with('status', 'Staff account enabled.');
    }

    public function manage(FindPharmacyStaffCandidateRequest $request, Pharmacy $pharmacy): View
    {
        $actor = $request->user();

        return view('dashboard.pharmacy', [
            'pharmacy' => $pharmacy,
            'staff' => $this->directory->staff($actor, $pharmacy),
            'candidate' => $this->directory->assignmentCandidate($actor, $request->validated('email')),
        ]);
    }
}
