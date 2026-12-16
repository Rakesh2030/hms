<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DoctorController extends Controller
{
    // Web controller mainly opens Blade pages.
    // Data is fetched through API using AJAX.

    public function index()
    {
        return view('doctors.index');
    }

    public function create()
    {
        return view('doctors.create');
    }

    public function store(Request $request)
    {
        // Old normal CRUD code.
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:doctors,email|unique:users,email',
            'specialization' => 'required',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make('password'),
        ]);

        $user->assignRole('Doctor');

        Doctor::create($request->all() + ['user_id' => $user->id]);

        return redirect()->route('doctors.index')
            ->with('success', 'Doctor added successfully.');
    }

    public function show(Doctor $doctor)
    {
        return view('doctors.show', compact('doctor'));
    }

    public function edit(Doctor $doctor)
    {
        return view('doctors.edit', compact('doctor'));
    }

    public function update(Request $request, Doctor $doctor)
    {
        // Old normal CRUD code.
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:doctors,email,' . $doctor->id,
            'specialization' => 'required',
        ]);

        $doctor->update($request->all());

        if ($doctor->user) {
            $doctor->user->update([
                'name' => $request->name,
                'email' => $request->email,
            ]);
        }

        return redirect()->route('doctors.index')
            ->with('success', 'Doctor updated successfully.');
    }

    public function destroy(Doctor $doctor)
    {
        // Old normal CRUD code.
        if ($doctor->user) {
            $doctor->user->delete();
        }

        $doctor->delete();

        return redirect()->route('doctors.index')
            ->with('success', 'Doctor deleted successfully.');
    }
}
