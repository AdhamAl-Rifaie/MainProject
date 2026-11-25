<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pharmacies\Actions\ManagePharmacyStaff;
use App\Domain\Pharmacies\Actions\PharmacyLifecycle;
use App\Domain\Pharmacies\Queries\PharmacyDirectory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacies\AssignPharmacyStaffRequest;
use App\Http\Requests\Pharmacies\ChangePharmacyStaffStatusRequest;
use App\Http\Requests\Pharmacies\ChangePharmacyStatusRequest;
use App\Http\Requests\Pharmacies\StorePharmacyRequest;
use App\Http\Resources\AccountResource;
use App\Http\Resources\PharmacyResource;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PharmacyManagementController extends Controller
{
    public function __construct(
        private PharmacyLifecycle $lifecycle,
        private ManagePharmacyStaff $staffManagement,
        private PharmacyDirectory $directory,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $pharmacies = $this->directory->all($request->user())->through(PharmacyResource::make(...));

        return response()->json($pharmacies);
    }

    public function store(StorePharmacyRequest $request): JsonResponse
    {
        $pharmacy = $this->lifecycle->create($request->user(), $request->validated());

        return response()->json(PharmacyResource::make($pharmacy), 201);
    }

    public function destroy(Request $request, Pharmacy $pharmacy): Response
    {
        $this->lifecycle->archive($request->user(), $pharmacy);

        return response()->noContent();
    }

    public function changeStatus(ChangePharmacyStatusRequest $request, Pharmacy $pharmacy): JsonResponse
    {
        $pharmacy = $this->lifecycle->changeStatus($request->user(), $pharmacy, $request->validated('status'));

        return response()->json(PharmacyResource::make($pharmacy));
    }

    public function confirm(Request $request, Pharmacy $pharmacy): JsonResponse
    {
        $pharmacy = $this->lifecycle->confirm($request->user(), $pharmacy);

        return response()->json(PharmacyResource::make($pharmacy));
    }

    public function staff(Request $request, Pharmacy $pharmacy): JsonResponse
    {
        $staff = $this->directory->staff($request->user(), $pharmacy)->through(AccountResource::make(...));

        return response()->json($staff);
    }

    public function assign(AssignPharmacyStaffRequest $request, Pharmacy $pharmacy): JsonResponse
    {
        $staffId = (int) $request->validated('user_id');
        $role = $request->validated('role');
        $this->staffManagement->assign($request->user(), $pharmacy, $staffId, $role);

        return response()->json(['user_id' => $staffId, 'role' => $role]);
    }

    public function unassign(Request $request, Pharmacy $pharmacy, User $user): Response
    {
        $this->staffManagement->unassign($request->user(), $pharmacy, $user);

        return response()->noContent();
    }

    public function changeStaffStatus(ChangePharmacyStaffStatusRequest $request, Pharmacy $pharmacy, User $user): JsonResponse
    {
        $suspended = $request->boolean('suspended');
        $this->staffManagement->changeStaffStatus($request->user(), $pharmacy, $user, $suspended);

        return response()->json(['user_id' => $user->id, 'suspended' => $suspended]);
    }

    public function enableStaff(Request $request, User $user): Response
    {
        $this->staffManagement->enable($request->user(), $user);

        return response()->noContent();
    }
}
