@php
    $emailParams = [
        'faculty_name' => $booked->facname,
        'student_name' => $student->sname,
        'to_email' => $booked->facemail,
        'session_title' => $booked->title,
        'date' => $booked->scheduledate,
        'time' => $booked->scheduletime,
    ];
@endphp
@if(config('services.emailjs.user_id') && config('services.emailjs.service_id') && config('services.emailjs.template_id'))
<script src="https://cdn.jsdelivr.net/npm/@emailjs/browser@3/dist/email.min.js" referrerpolicy="no-referrer"></script>
@endif
<script>
    (async function () {
        const details = {{ Js::from($emailParams) }};
        let sent = false;
        try {
            const { user_id, service_id: serviceId, template_id: templateId } = {{ Js::from(config('services.emailjs')) }};
            if (!user_id || !serviceId || !templateId || !window.emailjs) throw new Error();
            emailjs.init(user_id);
            await emailjs.send(serviceId, templateId, details);
            sent = true;
        } catch {
            const banner = document.querySelector('.status-banner--success');
            if (banner) {
                banner.textContent = 'Appointment booked. The email to your faculty member could not be sent.';
            }
        }

        const message = sent
            ? 'Successfully sent booking request email to ' + details.faculty_name + ' for ' + details.date + ' at ' + details.time
            : 'Failed to send automated email to ' + details.faculty_name + '. Your appointment is booked.';
        try {
            const response = await fetch('{{ route("notifications.log") }}', {
                method: 'POST',
                keepalive: true,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ title: sent ? 'Booking Email Sent' : 'Booking Email Failed', message })
            });
            if (!response.ok) throw new Error();
        } catch {
            const banner = document.querySelector('.status-banner--success');
            if (banner) banner.textContent += ' Could not save the email status in Notifications.';
        }
    })();
</script>
