@extends('layouts.hms')

@section('content')
    <div class="hero-banner mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <span class="badge bg-white bg-opacity-25 text-white mb-2">
                <i class="bi bi-person-gear me-1"></i> Account Settings
            </span>
            <h3 class="mb-1">My Profile</h3>
            <p class="hero-sub small mb-0">Manage your personal details, password, and account security</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <i class="bi bi-person-vcard text-primary me-2"></i>Profile Information
                </div>
                <div class="card-body">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <i class="bi bi-shield-lock text-primary me-2"></i>Update Password
                </div>
                <div class="card-body">
                    @include('profile.partials.update-password-form')
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card border-danger-subtle">
                <div class="card-header text-danger">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Danger Zone — Delete Account
                </div>
                <div class="card-body">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
@endsection
