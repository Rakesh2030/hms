@extends('layouts.hms')

@section('content')
    <div class="hero-banner mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <span class="badge bg-white bg-opacity-25 text-white mb-2">
                <i class="bi bi-shield-check me-1"></i> Administrator Console
            </span>
            <h3 class="mb-1">Hospital Overview</h3>
            <p class="hero-sub small mb-0">Real-time clinical operations, bed capacity, and billing summary</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('appointments.create') }}" class="btn btn-light btn-sm text-dark">
                <i class="bi bi-calendar-plus me-1"></i> New Appointment
            </a>
            <a href="{{ route('bed-allotments.create') }}" class="btn btn-outline-light btn-sm">
                <i class="bi bi-hospital me-1"></i> Allot Bed
            </a>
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
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-person-badge"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card stat-info h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Patients</h6>
                        <h3>{{ $patients }}</h3>
                    </div>
                    <div class="stat-icon bg-info-subtle text-info">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card stat-warning h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Appointments</h6>
                        <h3>{{ $appointments }}</h3>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card stat-success h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Available Beds</h6>
                        <h3>{{ $beds }}</h3>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="bi bi-hospital"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between p-4">
                    <div>
                        <h6 class="text-muted text-uppercase fw-bold small mb-1">Total Billing Revenue</h6>
                        <h2 class="fw-bolder text-primary mb-1">{{ number_format($billings, 2) }}</h2>
                        <span class="text-muted small">Cumulative recorded hospital invoices</span>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary" style="width: 60px; height: 60px;">
                        <i class="bi bi-cash-stack fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body p-4">
                    <h6 class="text-muted text-uppercase fw-bold small mb-3">Quick Management</h6>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('doctors.create') }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-plus-circle me-1"></i> Add Doctor
                        </a>
                        <a href="{{ route('patients.create') }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-plus-circle me-1"></i> Add Patient
                        </a>
                        <a href="{{ route('billings.create') }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-receipt me-1"></i> New Bill
                        </a>
                        <a href="{{ url('/docs/api') }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-braces me-1"></i> OpenAPI Docs
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
