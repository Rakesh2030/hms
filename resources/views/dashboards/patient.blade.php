@extends('layouts.hms')

@section('content')
    <div class="hero-banner mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <span class="badge bg-white bg-opacity-25 text-white mb-2">
                <i class="bi bi-person-heart me-1"></i> Patient Care Portal
            </span>
            <h3 class="mb-1">Hello, {{ $patient?->name ?? auth()->user()->name }}</h3>
            <p class="hero-sub small mb-0">Book doctor slots, download invoices, and manage your healthcare records</p>
        </div>
        <div class="d-flex gap-3 text-white small">
            <div><span class="opacity-75">Appointments:</span> <strong>{{ $appointments->count() }}</strong></div>
            <div><span class="opacity-75">Unpaid Bills:</span> <strong>{{ $billings->where('payment_status', 'unpaid')->count() }}</strong></div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-calendar-plus text-primary me-2"></i>Book New Appointment
        </div>
        <div class="card-body">
            <form id="patientBookingForm">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Select Doctor</label>
                        <select id="bookingDoctor" name="doctor_id" class="form-select" required>
                            <option value="">-- Choose Specialist --</option>
                            @foreach ($doctors as $doc)
                                <option value="{{ $doc->id }}">{{ $doc->name }} ({{ $doc->specialization }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Preferred Date</label>
                        <input type="date" id="bookingDate" name="appointment_date" class="form-control"
                            min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Available Time Slots</label>
                        <input type="hidden" id="selectedSlotTime" name="appointment_time" required>
                        <div id="slotsContainer" class="d-flex flex-wrap gap-2 p-3 rounded-3 bg-light border">
                            <span class="text-muted small">Select a doctor and date to view available slots.</span>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Problem / Symptoms (Optional)</label>
                        <textarea id="bookingProblem" name="problem" class="form-control" rows="2" placeholder="Describe your symptoms..."></textarea>
                    </div>

                    <div class="col-12">
                        <button type="submit" id="bookSlotBtn" class="btn btn-primary" disabled>
                            <i class="bi bi-check2-circle me-1"></i> Book Appointment
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-calendar2-check text-primary me-2"></i>My Appointments
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Action</th>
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
                                <td class="fw-semibold">{{ $appointment->doctor?->name ?? 'N/A' }}</td>
                                <td>{{ $appointment->appointment_date }}</td>
                                <td>{{ $appointment->appointment_time ? substr((string) $appointment->appointment_time, 0, 5) : '—' }}</td>
                                <td><span class="badge-soft {{ $badgeClass }}">{{ ucfirst($appointment->status) }}</span></td>
                                <td>
                                    @if (in_array($appointment->status, ['pending', 'approved'], true))
                                        <button type="button" class="btn btn-sm btn-danger"
                                            onclick="cancelPatientAppointment({{ $appointment->id }})">
                                            <i class="bi bi-x-circle me-1"></i>Cancel
                                        </button>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No appointments found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <i class="bi bi-receipt-cutoff text-primary me-2"></i>My Bills &amp; Invoices
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($billings as $billing)
                            <tr>
                                <td class="fw-semibold">{{ $billing->invoice_number ?? 'INV-' . $billing->id }}</td>
                                <td>{{ $billing->billing_date }}</td>
                                <td class="fw-bold">{{ number_format((float) $billing->amount, 2) }}</td>
                                <td>
                                    <span class="badge-soft {{ $billing->payment_status === 'paid' ? 'badge-soft-success' : 'badge-soft-warning' }}">
                                        {{ ucfirst($billing->payment_status) }}
                                    </span>
                                </td>
                                <td class="d-flex flex-wrap gap-2">
                                    <a href="{{ url('/api/v1/billings/' . $billing->id . '/pdf') }}" target="_blank"
                                        class="btn btn-sm btn-info">
                                        <i class="bi bi-file-earmark-pdf me-1"></i>Invoice PDF
                                    </a>
                                    @if ($billing->payment_status !== 'paid' && (float) $billing->amount > 0)
                                        <button type="button" class="btn btn-sm btn-success"
                                            onclick="payInvoice({{ $billing->id }})">
                                            <i class="bi bi-credit-card me-1"></i>Pay Now
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No bills found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    $(document).ready(function () {
        $('#bookingDoctor, #bookingDate').on('change', loadAvailableSlots);

        var params = new URLSearchParams(window.location.search);
        if (params.get('payment') === 'success') {
            Swal.fire('Payment Initiated', 'Your payment has been received. Status will update once confirmed.', 'success');
        } else if (params.get('payment') === 'cancelled') {
            Swal.fire('Cancelled', 'Payment was cancelled.', 'info');
        }
    });

    function loadAvailableSlots() {
        var doctorId = $('#bookingDoctor').val();
        var date = $('#bookingDate').val();

        $('#selectedSlotTime').val('');
        $('#bookSlotBtn').prop('disabled', true);

        if (!doctorId || !date) {
            $('#slotsContainer').html('<span class="text-muted small">Select a doctor and date to view available slots.</span>');
            return;
        }

        $('#slotsContainer').html('<span class="text-muted small">Loading slots...</span>');

        $.get('/api/v1/doctors/' + encodeURIComponent(doctorId) + '/available-slots', { date: date })
            .done(function (response) {
                var slots = (response.data && response.data.slots) ? response.data.slots : [];

                if (!slots.length) {
                    $('#slotsContainer').html('<span class="text-danger small">No schedule available for this doctor on the selected date.</span>');
                    return;
                }

                var html = '';
                $.each(slots, function (_, slot) {
                    var timeText = textValue(slot.time);
                    if (slot.available) {
                        html += '<button type="button" class="btn btn-sm btn-outline-primary slot-btn" data-time="' + timeText + '">' + timeText + '</button>';
                    } else {
                        html += '<button type="button" class="btn btn-sm btn-secondary" disabled>' + timeText + ' (Booked)</button>';
                    }
                });

                $('#slotsContainer').html(html);

                $('.slot-btn').on('click', function () {
                    $('.slot-btn').removeClass('btn-primary').addClass('btn-outline-primary');
                    $(this).removeClass('btn-outline-primary').addClass('btn-primary');
                    $('#selectedSlotTime').val($(this).data('time'));
                    $('#bookSlotBtn').prop('disabled', false);
                });
            })
            .fail(function (xhr) {
                $('#slotsContainer').html('<span class="text-danger small">Unable to load slots.</span>');
                showAjaxError(xhr);
            });
    }

    $('#patientBookingForm').on('submit', function (e) {
        e.preventDefault();

        var btn = $('#bookSlotBtn');
        btn.prop('disabled', true).text('Booking...');

        $.ajax({
            url: '/api/v1/patient/appointments',
            type: 'POST',
            data: {
                doctor_id: $('#bookingDoctor').val(),
                appointment_date: $('#bookingDate').val(),
                appointment_time: $('#selectedSlotTime').val(),
                problem: $('#bookingProblem').val()
            },
            success: function (response) {
                Swal.fire('Booked!', response.message, 'success').then(function () {
                    window.location.reload();
                });
            },
            error: function (xhr) {
                showAjaxError(xhr);
                btn.prop('disabled', false).text('Book Appointment');
            }
        });
    });

    function cancelPatientAppointment(id) {
        Swal.fire({
            title: 'Cancel this appointment?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, cancel it'
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/api/v1/patient/appointments/' + encodeURIComponent(id) + '/cancel',
                    type: 'PATCH',
                    success: function (response) {
                        Swal.fire('Cancelled', response.message, 'success').then(function () {
                            window.location.reload();
                        });
                    },
                    error: function (xhr) {
                        showAjaxError(xhr);
                    }
                });
            }
        });
    }

    function payInvoice(billingId) {
        $.ajax({
            url: '/api/v1/billings/' + encodeURIComponent(billingId) + '/checkout',
            type: 'POST',
            success: function (response) {
                var data = response.data || {};

                if (data.gateway === 'stripe' && data.checkout_url) {
                    window.location.href = data.checkout_url;
                    return;
                }

                if (data.gateway === 'razorpay' && typeof Razorpay !== 'undefined') {
                    var rzp = new Razorpay({
                        key: data.key,
                        amount: data.amount,
                        currency: data.currency,
                        name: @json($appSettings->site_name ?? 'HMS Medicare'),
                        description: data.invoice_number || ('Invoice #' + billingId),
                        order_id: data.order_id,
                        handler: function (rzpResponse) {
                            $.ajax({
                                url: '/api/v1/billings/' + encodeURIComponent(billingId) + '/verify-payment',
                                type: 'POST',
                                data: {
                                    razorpay_order_id: rzpResponse.razorpay_order_id,
                                    razorpay_payment_id: rzpResponse.razorpay_payment_id,
                                    razorpay_signature: rzpResponse.razorpay_signature
                                },
                                success: function (verifyRes) {
                                    Swal.fire('Paid!', verifyRes.message, 'success').then(function () {
                                        window.location.reload();
                                    });
                                },
                                error: function (xhr) {
                                    showAjaxError(xhr);
                                }
                            });
                        }
                    });
                    rzp.open();
                    return;
                }

                Swal.fire('Error', 'Payment gateway script could not be initialized.', 'error');
            },
            error: function (xhr) {
                showAjaxError(xhr);
            }
        });
    }
</script>
@endpush
