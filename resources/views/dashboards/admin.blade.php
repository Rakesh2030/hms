@extends('layouts.hms')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h3 class="fw-bold mb-0 text-dark">Hospital Overview</h3>
            <p class="text-muted small mb-0">Real-time clinical and patient metrics</p>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Doctors</h6>
                        <h3>{{ $doctors }}</h3>
                    </div>
                    <div class="bg-primary-subtle text-primary p-3 rounded-circle">
                        <i class="bi bi-person-badge fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Patients</h6>
                        <h3>{{ $patients }}</h3>
                    </div>
                    <div class="bg-info-subtle text-info p-3 rounded-circle">
                        <i class="bi bi-people fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Appointments</h6>
                        <h3>{{ $appointments }}</h3>
                    </div>
                    <div class="bg-warning-subtle text-warning p-3 rounded-circle">
                        <i class="bi bi-calendar-check fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Available Beds</h6>
                        <h3>{{ $beds }}</h3>
                    </div>
                    <div class="bg-success-subtle text-success p-3 rounded-circle">
                        <i class="bi bi-hospital fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-body d-flex align-items-center justify-content-between p-4">
            <div>
                <h6 class="text-muted text-uppercase fw-bold mb-1">Total Revenue / Billing</h6>
                <h2 class="fw-bolder text-primary mb-0">${{ number_format($billings, 2) }}</h2>
            </div>
            <div class="bg-light p-3 rounded-3 text-secondary">
                <i class="bi bi-cash-stack fs-2"></i>
            </div>
        </div>
    </div>
@endsection
