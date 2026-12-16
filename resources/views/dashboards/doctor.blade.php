@extends('layouts.hms')

@section('content')
    <div class="hero-banner mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <span class="badge bg-white bg-opacity-25 text-white mb-2">
                <i class="bi bi-stethoscope me-1"></i> {{ $doctor?->specialization ?? 'Medical Practitioner' }}
            </span>
            <h3 class="mb-1">Welcome, {{ $doctor?->name ?? auth()->user()->name }}</h3>
            <p class="hero-sub small mb-0">Manage your patient consultations and digital prescriptions</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('appointments.index') }}" class="btn btn-light btn-sm text-dark">
                <i class="bi bi-calendar2-check me-1"></i> Appointments
            </a>
            <a href="{{ route('prescriptions.create') }}" class="btn btn-outline-light btn-sm">
                <i class="bi bi-file-earmark-plus me-1"></i> Write Prescription
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="card stat-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Total Appointments</h6>
                        <h3>{{ $appointments->count() }}</h3>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-calendar2-week"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card stat-card stat-warning h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Pending / Approved</h6>
                        <h3>{{ $appointments->whereIn('status', ['pending', 'approved'])->count() }}</h3>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card stat-card stat-success h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Completed</h6>
                        <h3>{{ $appointments->where('status', 'completed')->count() }}</h3>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-check2-circle"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-calendar2-heart text-primary me-2"></i>My Appointments</span>
            <a href="{{ route('appointments.index') }}" class="btn btn-sm btn-outline-primary">Manage All</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($appointments as $appointment)
                            @php
                                $badgeClass = match($appointment->status) {
                                    'completed', 'approved' => 'badge-soft-success',
                                    'pending' => 'badge-soft-warning',
                                    'cancelled' => 'badge-soft-danger',
                                    default => 'badge-soft-muted',
                                };
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $appointment->patient?->name ?? 'N/A' }}</td>
                                <td>{{ $appointment->appointment_date }}</td>
                                <td>{{ $appointment->appointment_time ? substr((string) $appointment->appointment_time, 0, 5) : '—' }}</td>
                                <td><span class="badge-soft {{ $badgeClass }}">{{ ucfirst($appointment->status) }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No appointments scheduled yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
