<span @class([
    'badge',
    'badge--amber' => $status === \App\Enums\EnrollmentStatus::Pending,
    'badge--green' => $status === \App\Enums\EnrollmentStatus::Approved,
    'badge--red' => $status === \App\Enums\EnrollmentStatus::Rejected,
])>{{ $status->label() }}</span>
