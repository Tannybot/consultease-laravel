@extends('layouts.workspace', ['role' => 'faculty', 'page' => 'appointment'])

@section('content')
@php
        // Pure PHP helper function to render calendar
        $buildCalendar = function ($month, $year, $schedules, $appointments) {
            $daysOfWeek = array('Sun','Mon','Tue','Wed','Thu','Fri','Sat');
            $firstDayOfMonth = mktime(0,0,0,$month,1,$year);
            $numberDays = date('t',$firstDayOfMonth);
            $dateComponents = getdate($firstDayOfMonth);
            $monthName = $dateComponents['month'];
            $dayOfWeek = $dateComponents['wday'];

            $calendar = "<table class='calendar'>";
            $calendar .= "<caption>$monthName $year</caption>";
            $calendar .= "<tr>";
            foreach($daysOfWeek as $day) {
                $calendar .= "<th class='header'>$day</th>";
            }
            $calendar .= "</tr><tr>";

            if ($dayOfWeek > 0) {
                $calendar .= "<td colspan='$dayOfWeek'>&nbsp;</td>";
            }

            $currentDay = 1;
            while ($currentDay <= $numberDays) {
                if ($dayOfWeek == 7) {
                    $dayOfWeek = 0;
                    $calendar .= "</tr><tr>";
                }

                $currentDate = "$year-" . str_pad($month, 2, "0", STR_PAD_LEFT) . "-" . str_pad($currentDay, 2, "0", STR_PAD_LEFT);
                $class = 'day';
                $content = $currentDay;
                $description = $currentDate;
                $hasSession = isset($schedules[$currentDate]);
                $hasAppointment = isset($appointments[$currentDate]);
                if($hasSession){
                    $class .= ' has-session';
                    $description .= ', ' . count($schedules[$currentDate]) . ' sessions';
                    $content .= '<br><small>' . count($schedules[$currentDate]) . ' sess</small>';
                    if($hasAppointment){
                        $class .= ' has-appointment';
                        $description .= ', ' . count($appointments[$currentDate]) . ' bookings';
                        $content .= '<br><small>' . count($appointments[$currentDate]) . ' booked</small>';
                    }
                }
                $calendar .= "<td class='$class' data-date='$currentDate' tabindex='0' role='button' aria-pressed='false' aria-label='$description'>$content</td>";

                $currentDay++;
                $dayOfWeek++;
            }

            if ($dayOfWeek != 7) {
                $remainingDays = 7 - $dayOfWeek;
                $calendar .= "<td colspan='$remainingDays'>&nbsp;</td>";
            }

            $calendar .= "</tr>";
            $calendar .= "</table>";
            return $calendar;
        };
    @endphp
<div class="appt-layout">
                <div class="appt-calendar-panel">
                    {!! $buildCalendar(date('m'), date('Y'), $schedules, $appointments) !!}
                    <div class="cal-legend">
                        <span><span class="dot dot-session"></span> Has Sessions</span>
                        <span><span class="dot dot-booked"></span> Has Bookings</span>
                    </div>
                </div>
                <div class="appt-details-panel">
                    <div class="details-card">
                        <div class="details-header">
                            <div>Booking Details</div>
                            <div class="date-label" id="details-date-label">Choose a date</div>
                        </div>
                        <div class="details-body" id="details-body" aria-live="polite">
                            <div class="details-empty">
                                <img class="planner-art" src="{{ asset('img/arts/planner.svg') }}" width="158" height="107" alt="">
                                <p>Select a date on the calendar to view sessions and bookings</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
@endsection

@section('dialogs')
<dialog id="review-modal" class="review-modal" aria-label="Review student">
       <button type="button" class="close" aria-label="Close" onclick="closeReviewModal()"><x-icon name="close" /></button>
       <h3>Review Student</h3>
       <p class="review-notice" role="status"><x-icon name="alert" /> Reviews are unavailable. Ratings and comments cannot be saved.</p>
       <form id="review-form" action="{{ url('/faculty/submit-review') }}" method="post">
           @csrf
           <input type="hidden" name="appoid" id="review-appoid">
           <fieldset disabled>
           <label>Rating:</label>
           <div class="stars" role="radiogroup" aria-label="Rating">
               <input type="radio" id="star5" name="rating" value="5" aria-label="5 out of 5"><label for="star5"><x-icon name="star" /></label>
               <input type="radio" id="star4" name="rating" value="4" aria-label="4 out of 5"><label for="star4"><x-icon name="star" /></label>
               <input type="radio" id="star3" name="rating" value="3" aria-label="3 out of 5"><label for="star3"><x-icon name="star" /></label>
               <input type="radio" id="star2" name="rating" value="2" aria-label="2 out of 5"><label for="star2"><x-icon name="star" /></label>
               <input type="radio" id="star1" name="rating" value="1" aria-label="1 out of 5"><label for="star1"><x-icon name="star" /></label>
           </div>
           <label for="review-comments">Comments (optional)</label>
           <textarea id="review-comments" name="comments" placeholder="Leave your comments here..."></textarea>
           </fieldset>
           <div class="buttons">
               <button type="button" class="btn btn-primary-soft" onclick="closeReviewModal()">Cancel</button>
               <button type="submit" class="btn btn-primary" disabled>Submit Review</button>
           </div>
       </form>
   </dialog>

@if($action=='drop')
    <div class="overlay">
        <div class="popup">
            <h2>Cancel this booking?</h2>
            <a class="close" aria-label="Close" href="{{ route('faculty.appointment') }}"><x-icon name="close" /></a>
            <p>This will cancel booking #{{ $apponum }} for {{ $nameget }}.</p>
            <form class="ce-actions" action="{{ route('faculty.appointment.delete') }}" method="POST">
                @csrf
                <input type="hidden" name="appoid" value="{{ $id }}">
                <button type="submit" class="ce-button destructive">Yes, cancel</button>
                <a href="{{ route('faculty.appointment') }}" class="ce-button soft">Keep booking</a>
            </form>
        </div>
    </div>
@endif

    @foreach($schedules as $date => $sessions)
        <template id="day-{{ $date }}">
            <div class="details-section-title">Sessions ({{ count($sessions) }})</div>
            @foreach($sessions as $session)
                <div class="session-item">
                    <div class="sess-title">{{ $session['title'] }}</div>
                    <div class="sess-time"><x-icon name="clock" /> {{ $session['scheduletime'] }}</div>
                </div>
            @endforeach
            @if(!empty($appointments[$date]))
                <div class="details-section-title">Bookings ({{ count($appointments[$date]) }})</div>
                @foreach($appointments[$date] as $booking)
                    <div class="booking-item">
                        <div class="book-student">{{ $booking['sname'] }}</div>
                        <div class="book-meta">{{ $booking['title'] }} · {{ $booking['scheduletime'] }} · #{{ $booking['apponum'] }}</div>
                        <div class="book-actions">
                            <form action="{{ route('faculty.appointment.done') }}" method="POST">
                                @csrf
                                <input type="hidden" name="id" value="{{ $booking['appoid'] }}">
                                <button class="btn-done" type="submit"><x-icon name="tick" /> Done</button>
                            </form>
                            <form action="{{ route('faculty.appointment') }}" method="GET">
                                <input type="hidden" name="action" value="drop">
                                <input type="hidden" name="id" value="{{ $booking['appoid'] }}">
                                <input type="hidden" name="name" value="{{ $booking['sname'] }}">
                                <input type="hidden" name="apponum" value="{{ $booking['apponum'] }}">
                                <button class="btn-cancel" type="submit"><x-icon name="close" /> Cancel</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            @endif
        </template>
    @endforeach

    <script>

        var activeDay = null;

        document.addEventListener('DOMContentLoaded', function() {
            var days = document.querySelectorAll('.day');
            days.forEach(function(day) {
                day.addEventListener('keydown', function(event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        this.click();
                    }
                });
                day.addEventListener('click', function() {
                    var date = this.getAttribute('data-date');
                    if (activeDay) {
                        activeDay.classList.remove('active-day');
                        activeDay.setAttribute('aria-pressed', 'false');
                    }
                    this.classList.add('active-day');
                    this.setAttribute('aria-pressed', 'true');
                    activeDay = this;
                    showDetails(date);
                });
            });

            // Check for review action
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('action') === 'review') {
                const appoid = urlParams.get('id');
                document.getElementById('review-appoid').value = appoid;
                document.getElementById('review-modal').showModal();
            }
        });

        function showDetails(date) {
            var dateLabel = document.getElementById('details-date-label');
            var body = document.getElementById('details-body');

            // Format date display
            var d = new Date(date + 'T00:00:00');
            var options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            dateLabel.textContent = d.toLocaleDateString('en-US', options);

            const template = document.getElementById('day-' + date);
            if (template) {
                body.replaceChildren(template.content.cloneNode(true));
            } else {
                const empty = document.createElement('p');
                empty.className = 'details-empty';
                empty.textContent = 'No sessions or bookings on this date';
                body.replaceChildren(empty);
            }
        }

        function closeReviewModal() {
            document.getElementById('review-modal').close();
            // Optionally clear URL parameters if wanted
        }
    </script>
@endsection
