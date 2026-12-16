<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $appSettings->site_name ?? 'HMS Medicare' }}</title>
    @if (!empty($appSettings->favicon))
        <link rel="icon" href="{{ asset($appSettings->favicon) }}">
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
</head>

<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

            <div class="col-md-3 col-lg-2 sidebar" id="mobileSidebar">
                <div class="sidebar-brand d-flex align-items-center gap-2">
                    @if (!empty($appSettings->logo))
                        <img src="{{ asset($appSettings->logo) }}" alt="Logo" class="site-logo">
                    @else
                        <span class="sidebar-brand-icon"><i class="bi bi-heart-pulse-fill"></i></span>
                    @endif
                    <div class="lh-sm">
                        <div class="text-white fw-bold" style="font-size: 0.95rem;">{{ $appSettings->site_name ?? 'HMS Medicare' }}</div>
                        <small class="text-secondary" style="font-size: 0.72rem;">Clinical Suite</small>
                    </div>
                </div>

                @role('Admin')
                    <div class="sidebar-section-label">Overview</div>
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-grid-1x2-fill"></i> Dashboard
                    </a>

                    <div class="sidebar-section-label">Clinical</div>
                    <a href="{{ route('doctors.index') }}" class="{{ request()->routeIs('doctors.*') ? 'active' : '' }}">
                        <i class="bi bi-person-badge-fill"></i> Doctors
                    </a>
                    <a href="{{ route('patients.index') }}" class="{{ request()->routeIs('patients.*') ? 'active' : '' }}">
                        <i class="bi bi-people-fill"></i> Patients
                    </a>
                    <a href="{{ route('appointments.index') }}" class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}">
                        <i class="bi bi-calendar2-check-fill"></i> Appointments
                    </a>
                    <a href="{{ route('prescriptions.index') }}" class="{{ request()->routeIs('prescriptions.*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-medical-fill"></i> Prescriptions
                    </a>

                    <div class="sidebar-section-label">Operations</div>
                    <a href="{{ route('rooms.index') }}" class="{{ request()->routeIs('rooms.*') ? 'active' : '' }}">
                        <i class="bi bi-door-open-fill"></i> Rooms
                    </a>
                    <a href="{{ route('beds.index') }}" class="{{ request()->routeIs('beds.*') ? 'active' : '' }}">
                        <i class="bi bi-hospital-fill"></i> Beds
                    </a>
                    <a href="{{ route('bed-allotments.index') }}" class="{{ request()->routeIs('bed-allotments.*') ? 'active' : '' }}">
                        <i class="bi bi-clipboard2-pulse-fill"></i> Bed Allotments
                    </a>
                    <a href="{{ route('billings.index') }}" class="{{ request()->routeIs('billings.*') ? 'active' : '' }}">
                        <i class="bi bi-receipt-cutoff"></i> Billing
                    </a>

                    <div class="sidebar-section-label">System</div>
                    <a href="{{ route('settings.edit') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">
                        <i class="bi bi-gear-fill"></i> Settings
                    </a>
                    <a href="{{ url('/docs/api') }}" target="_blank">
                        <i class="bi bi-code-square"></i> API Docs
                    </a>
                @endrole

                @role('Doctor')
                    <div class="sidebar-section-label">Doctor Portal</div>
                    <a href="{{ route('doctor.dashboard') }}" class="{{ request()->routeIs('doctor.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-grid-1x2-fill"></i> Dashboard
                    </a>
                    <a href="{{ route('appointments.index') }}" class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}">
                        <i class="bi bi-calendar2-check-fill"></i> Appointments
                    </a>
                    <a href="{{ route('prescriptions.index') }}" class="{{ request()->routeIs('prescriptions.*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-medical-fill"></i> Prescriptions
                    </a>
                @endrole

                @role('Patient')
                    <div class="sidebar-section-label">Patient Portal</div>
                    <a href="{{ route('patient.dashboard') }}" class="{{ request()->routeIs('patient.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-heart-pulse-fill"></i> Dashboard
                    </a>
                @endrole

                <div class="sidebar-section-label">Account</div>
                <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">
                    <i class="bi bi-person-circle"></i> Profile
                </a>
            </div>

            <div class="col-md-9 col-lg-10 content">
                <nav class="navbar navbar-expand-lg hms-navbar">
                    <div class="container-fluid px-1">
                        <button class="btn btn-outline-secondary d-md-none me-2" type="button"
                            id="sidebarToggle"><i class="bi bi-list fs-5"></i></button>

                        <span class="navbar-brand d-flex align-items-center gap-2 mb-0">
                            @if (!empty($appSettings->logo))
                                <img src="{{ asset($appSettings->logo) }}" alt="Logo" class="site-logo d-md-none">
                            @endif
                            <span>{{ $appSettings->site_name ?? 'Hospital Management System' }}</span>
                        </span>

                        @php
                            $currentUser = auth()->user();
                            $roleName = $currentUser?->getRoleNames()->first() ?? 'User';
                            $initials = strtoupper(substr($currentUser?->name ?? 'U', 0, 2));
                        @endphp

                        <div class="ms-auto d-flex align-items-center gap-2">
                            <div class="user-pill d-none d-sm-inline-flex">
                                <span class="user-avatar">{{ $initials }}</span>
                                <div class="lh-1 pe-1">
                                    <div class="fw-semibold" style="font-size: 0.82rem;">{{ $currentUser->name }}</div>
                                    <small class="text-muted" style="font-size: 0.7rem;">{{ $roleName }}</small>
                                </div>
                            </div>
                            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-box-arrow-right"></i>
                                    <span class="d-none d-sm-inline">Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </nav>

                @if (session('success'))
                    <div class="alert alert-success d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @yield('content')

                <footer class="hms-footer">
                    {{ $appSettings->footer_text ?? 'Hospital Management System' }}
                </footer>
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(document).ready(function() {
            // Send CSRF token with AJAX requests because API CRUD is protected by login session.
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            $('#sidebarToggle').on('click', function() {
                $('#mobileSidebar, #sidebarBackdrop').toggleClass('show');
            });

            $('#sidebarBackdrop, #mobileSidebar a').on('click', function() {
                if ($(window).width() < 768) {
                    $('#mobileSidebar, #sidebarBackdrop').removeClass('show');
                }
            });

            // New API CRUD: every form with class api-form submits by AJAX.
            $('.api-form').on('submit', function(e) {
                e.preventDefault();

                var form = $(this);
                var button = form.find('button[type="submit"]');
                var oldButtonText = button.text();
                var formData = new FormData(this);

                button.prop('disabled', true).text('Saving...');

                $.ajax({
                    url: form.data('url'),
                    type: form.data('method'),
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        Swal.fire('Success', response.message, 'success').then(function() {
                            if (form.data('redirect')) {
                                window.location.href = form.data('redirect');
                            }
                        });
                    },
                    error: function(xhr) {
                        showAjaxError(xhr);
                    },
                    complete: function() {
                        button.prop('disabled', false).text(oldButtonText);
                    }
                });
            });

            // New API CRUD: edit pages fetch single record from API and fill the form.
            $('.edit-api-form').each(function() {
                var form = $(this);

                $.get(form.data('fetch-url'), function(response) {
                    $.each(response.data, function(key, value) {
                        form.find('[name="' + key + '"]').val(value);
                    });
                });
            });
        });

        // Show simple validation errors returned by API controller.
        function showAjaxError(xhr) {
            var message = 'Something went wrong.';

            if (xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
            }

            if (xhr.responseJSON && xhr.responseJSON.errors) {
                message = '';
                $.each(xhr.responseJSON.errors, function(key, errors) {
                    message += errors[0] + '<br>';
                });
            }

            Swal.fire('Error', message, 'error');
        }

        // Small helper used by AJAX tables (escapes HTML to prevent DOM XSS).
        function textValue(value) {
            if (value === null || value === undefined) {
                return '';
            }
            return $('<div>').text(String(value)).html();
        }
    </script>
    @stack('scripts')
</body>

</html>
