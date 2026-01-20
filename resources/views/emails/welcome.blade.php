@extends('emails.layout')

@section('content')
<h2>Welcome to {{ config('app.name') }}!</h2>

<p>Dear {{ $user->name }},</p>

<p>Welcome to our Education Management System! Your account has been successfully created and you can now access all the features available to you.</p>

<div class="info-box">
    <h3>Your Account Details:</h3>
    <table class="details-table">
        <tr>
            <th>Name:</th>
            <td>{{ $user->name }}</td>
        </tr>
        <tr>
            <th>Email:</th>
            <td>{{ $user->email }}</td>
        </tr>
        <tr>
            <th>Role:</th>
            <td>{{ ucfirst($user->getRoleNames()->first()) }}</td>
        </tr>
        @if($password)
        <tr>
            <th>Temporary Password:</th>
            <td><strong>{{ $password }}</strong></td>
        </tr>
        @endif
    </table>
</div>

@if($password)
<div class="warning-box">
    <p><strong>Important:</strong> Please change your password after your first login for security purposes.</p>
</div>
@endif

<p>Click the button below to access your dashboard:</p>

<a href="{{ $loginUrl }}" class="button">Access Dashboard</a>

<h3>What you can do:</h3>
<ul>
    @if($user->hasRole('student'))
    <li>View and submit assignments</li>
    <li>Check your attendance</li>
    <li>Make fee payments</li>
    <li>Track your academic progress</li>
    <li>Access study materials</li>
    @elseif($user->hasRole('teacher'))
    <li>Manage your classes and students</li>
    <li>Create and grade assignments</li>
    <li>Track student attendance</li>
    <li>View student progress</li>
    <li>Communicate with students</li>
    @elseif($user->hasRole('admin'))
    <li>Manage students and teachers</li>
    <li>Oversee academic activities</li>
    <li>Generate reports</li>
    <li>Handle fee management</li>
    <li>Monitor system activities</li>
    @endif
</ul>

<p>If you have any questions or need assistance, please don't hesitate to contact our support team.</p>

<p>Best regards,<br>
The {{ config('app.name') }} Team</p>
@endsection