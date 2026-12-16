<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Bed;
use App\Models\BedAllotment;
use App\Models\Billing;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\InvoiceItem;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with clean Indian-style demo data.
     */
    public function run(): void
    {
        // 1. Roles
        foreach (['Admin', 'Doctor', 'Patient'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        // 2. Default Hospital Settings (keep existing settings if already configured)
        if (! Setting::exists()) {
            Setting::create([
                'site_name' => 'Rudra Medicare Hospital',
                'footer_text' => 'Rudra Medicare Hospital — Ahmedabad, Gujarat',
            ]);
        }

        // 3. Admin Account
        $admin = User::firstOrCreate(
            ['email' => 'admin@hospital.com'],
            [
                'name' => 'Admin Desk',
                'password' => Hash::make('password'),
            ]
        );
        $admin->assignRole('Admin');

        // 4. Doctors (includes default doctor@hospital.com login)
        $doctorsData = [
            [
                'name' => 'Dr. Rajesh Sharma',
                'email' => 'doctor@hospital.com',
                'phone' => '9825011223',
                'specialization' => 'General Medicine',
                'qualification' => 'MBBS, MD (Medicine)',
                'address' => 'CG Road, Navrangpura, Ahmedabad',
            ],
            [
                'name' => 'Dr. Priya Nair',
                'email' => 'priya.nair@hospital.com',
                'phone' => '9845022334',
                'specialization' => 'Cardiology',
                'qualification' => 'MBBS, DM (Cardiology)',
                'address' => 'Indiranagar, Bengaluru',
            ],
            [
                'name' => 'Dr. Amitabh Verma',
                'email' => 'amitabh.verma@hospital.com',
                'phone' => '9811033445',
                'specialization' => 'Orthopedics',
                'qualification' => 'MBBS, MS (Ortho)',
                'address' => 'Lajpat Nagar, New Delhi',
            ],
            [
                'name' => 'Dr. Sneha Kulkarni',
                'email' => 'sneha.kulkarni@hospital.com',
                'phone' => '9822044556',
                'specialization' => 'Pediatrics',
                'qualification' => 'MBBS, DCH',
                'address' => 'Kothrud, Pune',
            ],
            [
                'name' => 'Dr. Vikram Joshi',
                'email' => 'vikram.joshi@hospital.com',
                'phone' => '9829055667',
                'specialization' => 'Dermatology',
                'qualification' => 'MBBS, MD (Skin)',
                'address' => 'C-Scheme, Jaipur',
            ],
        ];

        $doctors = [];
        foreach ($doctorsData as $item) {
            $user = User::firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => Hash::make('password'),
                ]
            );
            $user->assignRole('Doctor');

            $doctors[$item['email']] = Doctor::firstOrCreate(
                ['email' => $item['email']],
                $item + ['user_id' => $user->id]
            );
        }

        // 5. Doctor OPD Schedules (Mon-Sat for all doctors + Sunday morning OPD for Dr. Rajesh Sharma)
        foreach ($doctors as $email => $doctor) {
            $days = $email === 'doctor@hospital.com' ? [0, 1, 2, 3, 4, 5, 6] : [1, 2, 3, 4, 5, 6];

            foreach ($days as $day) {
                DoctorSchedule::firstOrCreate(
                    [
                        'doctor_id' => $doctor->id,
                        'day_of_week' => $day,
                        'start_time' => '09:30:00',
                    ],
                    [
                        'end_time' => '13:00:00',
                        'slot_minutes' => 30,
                        'is_active' => true,
                    ]
                );
            }
        }

        // 6. Patients (includes default patient@hospital.com login)
        $patientsData = [
            [
                'name' => 'Rahul Patel',
                'email' => 'patient@hospital.com',
                'phone' => '9898123456',
                'age' => 30,
                'gender' => 'male',
                'blood_group' => 'O+',
                'address' => 'Satellite Road, Ahmedabad',
            ],
            [
                'name' => 'Ananya Deshmukh',
                'email' => 'ananya.deshmukh@hospital.com',
                'phone' => '9765234567',
                'age' => 27,
                'gender' => 'female',
                'blood_group' => 'A+',
                'address' => 'Shivajinagar, Pune',
            ],
            [
                'name' => 'Suresh Iyer',
                'email' => 'suresh.iyer@hospital.com',
                'phone' => '9880345678',
                'age' => 54,
                'gender' => 'male',
                'blood_group' => 'B+',
                'address' => 'Jayanagar, Bengaluru',
            ],
            [
                'name' => 'Pooja Gupta',
                'email' => 'pooja.gupta@hospital.com',
                'phone' => '9828456789',
                'age' => 35,
                'gender' => 'female',
                'blood_group' => 'AB+',
                'address' => 'Malviya Nagar, Jaipur',
            ],
            [
                'name' => 'Karan Malhotra',
                'email' => 'karan.malhotra@hospital.com',
                'phone' => '9814567890',
                'age' => 42,
                'gender' => 'male',
                'blood_group' => 'O-',
                'address' => 'Sector 17, Chandigarh',
            ],
            [
                'name' => 'Meera Reddy',
                'email' => 'meera.reddy@hospital.com',
                'phone' => '9849678901',
                'age' => 61,
                'gender' => 'female',
                'blood_group' => 'A-',
                'address' => 'Banjara Hills, Hyderabad',
            ],
        ];

        $patients = [];
        foreach ($patientsData as $item) {
            $user = User::firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => Hash::make('password'),
                ]
            );
            $user->assignRole('Patient');

            $patients[$item['email']] = Patient::firstOrCreate(
                ['email' => $item['email']],
                $item + ['user_id' => $user->id]
            );
        }

        // 7. Rooms & Beds
        $roomsData = [
            ['room_number' => '101', 'room_type' => 'General Ward', 'floor' => '1', 'price_per_day' => 1000, 'beds' => ['B1', 'B2', 'B3']],
            ['room_number' => '201', 'room_type' => 'Semi-Private', 'floor' => '2', 'price_per_day' => 2200, 'beds' => ['B1', 'B2', 'B3']],
            ['room_number' => '301', 'room_type' => 'Private AC', 'floor' => '3', 'price_per_day' => 4000, 'beds' => ['B1', 'B2']],
            ['room_number' => '401', 'room_type' => 'ICU', 'floor' => '4', 'price_per_day' => 7500, 'beds' => ['ICU-1', 'ICU-2']],
        ];

        $beds = [];
        foreach ($roomsData as $roomItem) {
            $room = Room::firstOrCreate(
                ['room_number' => $roomItem['room_number']],
                [
                    'room_type' => $roomItem['room_type'],
                    'floor' => $roomItem['floor'],
                    'price_per_day' => $roomItem['price_per_day'],
                ]
            );

            foreach ($roomItem['beds'] as $bedNo) {
                $beds[$roomItem['room_number'] . '-' . $bedNo] = Bed::firstOrCreate(
                    [
                        'room_id' => $room->id,
                        'bed_number' => $bedNo,
                    ],
                    ['status' => 'available']
                );
            }
        }

        // 8. Appointments
        $drRajesh = $doctors['doctor@hospital.com'];
        $drPriya = $doctors['priya.nair@hospital.com'];
        $drAmitabh = $doctors['amitabh.verma@hospital.com'];
        $drSneha = $doctors['sneha.kulkarni@hospital.com'];
        $drVikram = $doctors['vikram.joshi@hospital.com'];

        $rahul = $patients['patient@hospital.com'];
        $ananya = $patients['ananya.deshmukh@hospital.com'];
        $suresh = $patients['suresh.iyer@hospital.com'];
        $pooja = $patients['pooja.gupta@hospital.com'];
        $karan = $patients['karan.malhotra@hospital.com'];
        $meera = $patients['meera.reddy@hospital.com'];

        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $appointmentsData = [
            [
                'doctor_id' => $drRajesh->id,
                'patient_id' => $rahul->id,
                'appointment_date' => $today,
                'appointment_time' => '10:00:00',
                'status' => 'approved',
                'problem' => 'Seasonal viral fever and mild throat pain',
            ],
            [
                'doctor_id' => $drPriya->id,
                'patient_id' => $rahul->id,
                'appointment_date' => $tomorrow,
                'appointment_time' => '11:00:00',
                'status' => 'pending',
                'problem' => 'Annual cardiac health checkup and ECG review',
            ],
            [
                'doctor_id' => $drRajesh->id,
                'patient_id' => $ananya->id,
                'appointment_date' => $today,
                'appointment_time' => '10:30:00',
                'status' => 'pending',
                'problem' => 'Persistent headache and fatigue for 3 days',
            ],
            [
                'doctor_id' => $drRajesh->id,
                'patient_id' => $pooja->id,
                'appointment_date' => $yesterday,
                'appointment_time' => '11:30:00',
                'status' => 'completed',
                'problem' => 'Routine blood pressure and diabetes follow-up',
            ],
            [
                'doctor_id' => $drAmitabh->id,
                'patient_id' => $karan->id,
                'appointment_date' => $tomorrow,
                'appointment_time' => '10:00:00',
                'status' => 'approved',
                'problem' => 'Right knee joint pain after morning walk',
            ],
            [
                'doctor_id' => $drSneha->id,
                'patient_id' => $meera->id,
                'appointment_date' => $yesterday,
                'appointment_time' => '12:00:00',
                'status' => 'completed',
                'problem' => 'General weakness and vitamin checkup',
            ],
            [
                'doctor_id' => $drVikram->id,
                'patient_id' => $suresh->id,
                'appointment_date' => $today,
                'appointment_time' => '12:00:00',
                'status' => 'cancelled',
                'problem' => 'Skin rash consultation',
            ],
        ];

        foreach ($appointmentsData as $appt) {
            Appointment::firstOrCreate(
                [
                    'doctor_id' => $appt['doctor_id'],
                    'patient_id' => $appt['patient_id'],
                    'appointment_date' => $appt['appointment_date'],
                    'appointment_time' => $appt['appointment_time'],
                ],
                [
                    'status' => $appt['status'],
                    'problem' => $appt['problem'],
                ]
            );
        }

        // 9. Prescriptions
        $prescriptionsData = [
            [
                'doctor_id' => $drRajesh->id,
                'patient_id' => $rahul->id,
                'prescription_date' => $today,
                'medicines' => "1. Tab. Dolo 650mg — 1 tab SOS for fever (after food)\n2. Tab. Azithral 500mg — 1-0-0 x 3 days\n3. Syp. Ascoril LS — 10ml twice daily",
                'notes' => 'Drink warm water, take rest for 2 days, and avoid cold drinks.',
            ],
            [
                'doctor_id' => $drRajesh->id,
                'patient_id' => $pooja->id,
                'prescription_date' => $yesterday,
                'medicines' => "1. Tab. Telma 40mg — 1-0-0 before breakfast\n2. Tab. Glycomet 500mg SR — 0-0-1 after dinner",
                'notes' => 'Monitor fasting sugar after 15 days and reduce salt intake.',
            ],
            [
                'doctor_id' => $drAmitabh->id,
                'patient_id' => $karan->id,
                'prescription_date' => $yesterday,
                'medicines' => "1. Tab. Shelcal 500mg — 0-1-0 after lunch x 30 days\n2. Gel Volini — Apply gently twice daily",
                'notes' => 'Avoid climbing stairs for a week and do light knee stretching.',
            ],
        ];

        foreach ($prescriptionsData as $rx) {
            Prescription::firstOrCreate(
                [
                    'doctor_id' => $rx['doctor_id'],
                    'patient_id' => $rx['patient_id'],
                    'prescription_date' => $rx['prescription_date'],
                ],
                [
                    'medicines' => $rx['medicines'],
                    'notes' => $rx['notes'],
                ]
            );
        }

        // 10. Bed Allotments (2 admitted + 1 discharged)
        $icuBed = $beds['401-ICU-1'];
        $semiBed = $beds['201-B1'];
        $privateBed = $beds['301-B1'];

        BedAllotment::firstOrCreate(
            [
                'bed_id' => $icuBed->id,
                'patient_id' => $suresh->id,
                'allotment_date' => now()->subDays(2)->toDateString(),
            ],
            ['status' => 'admitted']
        );
        $icuBed->update(['status' => 'occupied']);

        BedAllotment::firstOrCreate(
            [
                'bed_id' => $semiBed->id,
                'patient_id' => $meera->id,
                'allotment_date' => now()->subDay()->toDateString(),
            ],
            ['status' => 'admitted']
        );
        $semiBed->update(['status' => 'occupied']);

        $dischargedAllotment = BedAllotment::firstOrCreate(
            [
                'bed_id' => $privateBed->id,
                'patient_id' => $karan->id,
                'allotment_date' => now()->subDays(4)->toDateString(),
            ],
            [
                'discharge_date' => now()->subDay()->toDateString(),
                'status' => 'discharged',
            ]
        );
        $privateBed->update(['status' => 'available']);

        // 11. Billings & Invoice Items (includes Paid + Unpaid for Rahul Patel & Discharge Invoice for Karan)
        $rahulPaid = Billing::firstOrCreate(
            ['invoice_number' => 'INV-DEMO-1001'],
            [
                'patient_id' => $rahul->id,
                'amount' => 800.00,
                'payment_status' => 'paid',
                'gateway' => 'razorpay',
                'transaction_id' => 'pay_demo_rahul_1001',
                'billing_date' => now()->subDays(3)->toDateString(),
                'paid_at' => now()->subDays(3),
                'notes' => 'OPD Consultation & CBC Blood Test',
            ]
        );
        if ($rahulPaid->items()->count() === 0) {
            InvoiceItem::create([
                'billing_id' => $rahulPaid->id,
                'description' => 'General Medicine Consultation (Dr. Rajesh Sharma)',
                'quantity' => 1,
                'unit_price' => 500.00,
                'total_price' => 500.00,
            ]);
            InvoiceItem::create([
                'billing_id' => $rahulPaid->id,
                'description' => 'CBC & Blood Sugar Laboratory Panel',
                'quantity' => 1,
                'unit_price' => 300.00,
                'total_price' => 300.00,
            ]);
        }

        $rahulUnpaid = Billing::firstOrCreate(
            ['invoice_number' => 'INV-DEMO-1002'],
            [
                'patient_id' => $rahul->id,
                'amount' => 1500.00,
                'payment_status' => 'unpaid',
                'billing_date' => $today,
                'notes' => 'Cardiology Consultation & 12-Lead ECG Charges',
            ]
        );
        if ($rahulUnpaid->items()->count() === 0) {
            InvoiceItem::create([
                'billing_id' => $rahulUnpaid->id,
                'description' => 'Cardiology Consultation (Dr. Priya Nair)',
                'quantity' => 1,
                'unit_price' => 1000.00,
                'total_price' => 1000.00,
            ]);
            InvoiceItem::create([
                'billing_id' => $rahulUnpaid->id,
                'description' => '12-Lead ECG Screening',
                'quantity' => 1,
                'unit_price' => 500.00,
                'total_price' => 500.00,
            ]);
        }

        $karanDischargeBill = Billing::firstOrCreate(
            ['invoice_number' => 'INV-DEMO-1003'],
            [
                'patient_id' => $karan->id,
                'bed_allotment_id' => $dischargedAllotment->id,
                'amount' => 12000.00,
                'payment_status' => 'paid',
                'gateway' => 'stripe',
                'transaction_id' => 'pi_demo_karan_1003',
                'billing_date' => now()->subDay()->toDateString(),
                'paid_at' => now()->subDay(),
                'notes' => 'Discharge invoice for 3 day(s) in Room 301 (Private AC)',
            ]
        );
        if ($karanDischargeBill->items()->count() === 0) {
            InvoiceItem::create([
                'billing_id' => $karanDischargeBill->id,
                'description' => 'Bed B1 - Room 301 (Private AC) × 3 day(s)',
                'quantity' => 3,
                'unit_price' => 4000.00,
                'total_price' => 12000.00,
            ]);
        }

        Billing::firstOrCreate(
            ['invoice_number' => 'INV-DEMO-1004'],
            [
                'patient_id' => $ananya->id,
                'amount' => 650.00,
                'payment_status' => 'unpaid',
                'billing_date' => $today,
                'notes' => 'OPD Consultation & Pharmacy Charges',
            ]
        );
    }
}
