@foreach($rows as $row)
    @php
        $user = $row['user'];
        $completion = $row['completion'];
        $phone = preg_replace('/\D+/', '', (string) $user?->phone);
        $whatsapp = preg_replace('/\D+/', '', (string) $user?->whatsapp_no);
        $phoneDial = strlen($phone) === 10 ? '91' . $phone : $phone;
        $whatsappDial = strlen($whatsapp) === 10 ? '91' . $whatsapp : $whatsapp;
    @endphp
    <tr data-completion-id="{{ $completion->id }}">
        <td><input class="form-control shadow-none row-field name-field" type="text"
                value="{{ $user?->name ?? 'Deleted user' }}" aria-label="Name" readonly></td>
        <td><input class="form-control shadow-none row-field" type="text" value="Day {{ $completion->day }}"
                aria-label="Day" readonly></td>
        <td><input class="form-control shadow-none row-field" type="text" value="{{ $row['gap'] }}" aria-label="Gap"
                readonly></td>
        <td><input type="number" class="form-control shadow-none row-field mark-input" min="0" max="100" step="1"
                placeholder="Mark" value="{{ $completion->mark }}" data-saved="{{ $completion->mark }}"
                data-url="{{ route('follow-up.hr.check-now.mark', $completion) }}"
                aria-label="Mark for {{ $user?->name ?? 'user' }} Day {{ $completion->day }}"><span class="mark-status"
                role="status" aria-live="polite"></span></td>
        <td>
            <div class="contact-links">
                @if($phone)<a href="tel:+{{ $phoneDial }}" aria-label="Call {{ $user?->name }} at {{ $user?->phone }}"
                title="Call {{ $user?->phone }}"><i class="fa-solid fa-mobile-screen-button"></i></a>@endif
                @if($whatsapp)<a href="https://wa.me/{{ $whatsappDial }}" target="_blank" rel="noopener noreferrer"
                    aria-label="WhatsApp {{ $user?->name }} at {{ $user?->whatsapp_no }}"
                title="WhatsApp {{ $user?->whatsapp_no }}"><i class="fa-brands fa-whatsapp"></i></a>@endif
                @if(!$phone && !$whatsapp)<span>—</span>@endif
            </div>
        </td>
    </tr>
@endforeach