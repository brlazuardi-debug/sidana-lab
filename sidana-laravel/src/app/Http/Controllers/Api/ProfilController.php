<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

class ProfilController extends Controller
{
    public function show(Request $request)
    {
        return new UserResource($request->user()->load('organisasi'));
    }

    /**
     * PATCH /api/v1/profil
     * [KEAMANAN – P12 BOPLA / Mass Assignment] Memakai Form Request yang
     * sama dengan versi web, jadi aturan field yang boleh diubah konsisten.
     */
    public function update(ProfileUpdateRequest $request)
    {
        $request->user()->update($request->validated());

        return new UserResource($request->user()->fresh('organisasi'));
    }
}
