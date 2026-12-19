@extends('layouts.workspace', ['role' => 'student', 'page' => 'faculty'])

@section('content')
@include('shared.directory', [
    'path' => route('student.faculty'),
    'isFaculty' => true,
    'people' => $faculties,
    'suggestions' => $faculties,
])
@endsection

@section('dialogs')
@if($action == 'view' && $selectedFaculty)
    @include('shared.profile', [
        'type' => 'Faculty',
        'person' => $selectedFaculty,
        'name' => $selectedFaculty->facname,
        'back' => 'student.faculty',
        'fields' => [
            'Faculty ID' => 'F-'.$selectedFaculty->facid,
            'Subject' => $spcil_name,
            'Telephone' => $selectedFaculty->factel,
            'Email' => $selectedFaculty->facemail,
        ],
    ])
@elseif($action == 'availability')
        @php
            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            $has_availability = false;
        @endphp
        <div id="popup1" class="overlay">
            <div class="popup">
                <center>
                    <h2>Availability for {{ substr($name,0,40) }}</h2>
                    <a class="close" aria-label="Close" href="{{ url('/student/faculty') }}">&times;</a>
                    <div class="content">
                        <table class="sub-table" border="0" style="width:100%; text-align:left;">
                            <thead>
                                <tr>
                                    <th class="table-headin">Day</th>
                                    <th class="table-headin">Consultation hours</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for($d=1; $d<=7; $d++)
                                    @php
                                        $day_name = $days[$d-1];
                                        $slots = isset($availabilities[$d]) ? $availabilities[$d] : [];
                                        $times = [];
                                        foreach($slots as $slot){
                                            $times[] = substr($slot->start_time, 0, 5) . ' - ' . substr($slot->end_time, 0, 5);
                                        }
                                        $time_str = implode(', ', $times);
                                    @endphp
                                    @if(count($times) > 0)
                                        @php $has_availability = true; @endphp
                                        <tr>
                                            <td>{{ $day_name }}</td>
                                            <td>{{ $time_str }}</td>
                                        </tr>
                                    @endif
                                @endfor

                                @if(!$has_availability)
                                    <tr><td colspan="2" style="text-align:center;">No availability set.</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    <div style="display: flex;justify-content: center;margin-top:20px;">
                        <a href="{{ url('/student/faculty') }}" class="non-style-link"><button class="btn-primary btn">OK</button></a>
                    </div>
                </center>
            </div>
        </div>
    @elseif($action == 'book')

        <div id="popup1" class="overlay">
            <div class="popup">
                <center>
                    <h2>Find a session</h2>
                    <a class="close" aria-label="Close" href="{{ url('/student/faculty') }}">&times;</a>
                    <div class="content">
                        Choose an available session with {{ $name }}.
                    </div>
                    <form action="{{ url('/student/schedule') }}" method="post" style="display: flex">
                        @csrf
                        <input type="hidden" name="search" value="{{ $name }}">
                        <div style="display: flex;justify-content:center;margin-left:0;margin-top:6%;margin-bottom:6%;">
                            <input type="submit" value="View sessions" class="btn-primary btn">
                        </div>
                    </form>
                </center>
            </div>
        </div>
    @endif
@endsection
