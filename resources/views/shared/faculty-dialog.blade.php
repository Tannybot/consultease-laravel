@if($showHours)
    <div id="popup1" class="overlay">
        @include('shared.faculty-hours')
    </div>
@else
    <dialog class="faculty-dialog" aria-labelledby="hours-title"></dialog>
@endif
