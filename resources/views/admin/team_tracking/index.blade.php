@extends('admin.layouts.app')
@section('content')


<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            
            <div class="main-table-container">
        <!--<form method="GET">-->
        
        <!--    <div class="row">-->
        
        <!--        <div class="col-md-4">-->
        <!--            <label> Team</label>-->
        <!--            <select name="team_id" class="form-control" onchange="this.form.submit()" disabled>-->
        <!--                <option value="">Select</option>-->
        <!--                @foreach($teams as $team)-->
        <!--                    <option value="{{ $team->id }}"-->
        <!--                        {{ request('team_id') == $team->id ? 'selected' : '' }}>-->
        <!--                        {{ $team->team_title }}-->
        <!--                    </option>-->
        <!--                @endforeach-->
        <!--            </select>-->
        <!--        </div>-->
                
        <!--        <div class="col-md-4 mt-4">-->
        <!--            <a href="{{ route('admin.team.tracking.export', ['team_id' => request('team_id')]) }}" -->
        <!--               class="btn btn-danger ">-->
        <!--               Export PDF-->
        <!--            </a>-->
        <!--        </div>-->
        <!--    </div>-->
        <!--</form>-->
        
        <!--<hr>-->
        
        <!--<div class="org-chart-modern">-->

        <!--    <div class="node main">-->
        <!--        {{ $selectedTeam->team_title ?? '-' }}-->
        <!--    </div>-->
        
        <!--    <div class="connector"></div>-->
        
        <!--    <div class="node owner">-->
        <!--        <div class="label">OWNER</div>-->
        <!--        <div class="name">{{ $owner->name ?? '-' }}</div>-->
        <!--        <div class="phone">{{ $owner->phone ?? '-' }}</div>-->
        <!--    </div>-->
        
        <!--    <div class="connector"></div>-->
        
        <!--    <div class="node director">-->
        <!--        <div class="label">DIRECTOR</div>-->
        <!--        <div class="name">{{ $director->name ?? '-' }}</div>-->
        <!--        <div class="phone">{{ $director->phone ?? '-' }}</div>-->
        <!--    </div>-->
        
        <!--    <div class="connector"></div>-->
        
        <!--    <div class="members">-->
        <!--        @foreach($members as $mem)-->
        <!--            <div class="node member">-->
        <!--                <div class="name">{{ $mem->user->name }}</div>-->
        <!--                <div class="phone">{{ $mem->user->phone }}</div>-->
        <!--            </div>-->
        <!--        @endforeach-->
        <!--    </div>-->
        
        <!--</div>-->
        
        <!--<form method="GET">-->

        <!--        <div class="row">-->
            
        <!--            {{-- Select Team --}}-->
        <!--            <div class="col-md-3">-->
        <!--                <label>Select Team</label>-->
        <!--                <select name="team_id" class="form-control" onchange="this.form.submit()">-->
        <!--                    <option value="">Select</option>-->
        <!--                    @foreach($teams as $team)-->
        <!--                        <option value="{{ $team->id }}"-->
        <!--                            {{ request('team_id') == $team->id ? 'selected' : '' }}>-->
        <!--                            {{ $team->team_title }}-->
        <!--                        </option>-->
        <!--                    @endforeach-->
        <!--                </select>-->
        <!--            </div>-->
            
        <!--            {{-- Role Filter --}}-->
        <!--            <div class="col-md-3">-->
        <!--                <label>Role</label>-->
        <!--                <select name="role" class="form-control" onchange="this.form.submit()">-->
        <!--                    <option value="">All</option>-->
        <!--                    <option value="Director">Director</option>-->
        <!--                    <option value="Team Leader">Team Leader</option>-->
        <!--                    <option value="Trainee">Trainee</option>-->
        <!--                </select>-->
        <!--            </div>-->
            
        <!--            {{-- Owner --}}-->
        <!--            <div class="col-md-2">-->
        <!--                <label>Owner</label>-->
        <!--                <input type="text" class="form-control"-->
        <!--                    value="{{ $owner->name ?? '' }}" readonly>-->
        <!--            </div>-->
            
        <!--            {{-- Email --}}-->
        <!--            <div class="col-md-2">-->
        <!--                <label>Email</label>-->
        <!--                <input type="text" class="form-control"-->
        <!--                    value="{{ $owner->email ?? '' }}" readonly>-->
        <!--            </div>-->
            
        <!--            {{-- Phone --}}-->
        <!--            <div class="col-md-2">-->
        <!--                <label>Phone</label>-->
        <!--                <input type="text" class="form-control"-->
        <!--                    value="{{ $owner->phone ?? '' }}" readonly>-->
        <!--            </div>-->
            
        <!--        </div>-->
        <!--    </form>-->
            
        <!--    <hr>-->
            
            <!--<div class="mb-3">-->
            {{--    <strong>Directors: {{ $directorsCount }}</strong>--}}
            
            <!--    <a href="{{ route('admin.team.tracking.export', ['team_id' => request('team_id')]) }}"-->
            <!--       class="btn btn-success float-end">-->
            <!--        Export PDF-->
            <!--    </a>-->
            <!--</div>-->
            
            <!--<table class="table table-bordered">-->
            <!--    <thead>-->
            <!--        <tr>-->
            <!--            <th>SL NO</th>-->
            <!--            <th>Name</th>-->
            <!--            <th>Email</th>-->
            <!--            <th>Phone</th>-->
            <!--            <th>Role</th>-->
            <!--            <th>Referred By</th>-->
            <!--        </tr>-->
            <!--    </thead>-->
            
            <!--    <tbody>-->
            <!--        @forelse($members as $item)-->
            <!--        <tr>-->
            <!--            <td>{{ $loop->iteration }}</td>-->
            <!--            <td>{{ $item->user->name ?? '' }}</td>-->
            <!--            <td>{{ $item->user->email ?? '-' }}</td>-->
            <!--            <td>{{ $item->user->phone ?? '-' }}</td>-->
            <!--            <td>{{ $item->user->roles->name ?? '-' }}</td>-->
            <!--            <td>{{ $item->referrer->name ?? '-' }}</td>-->
            <!--        </tr>-->
            <!--        @empty-->
            <!--        <tr>-->
            <!--            <td colspan="5">No Data Found</td>-->
            <!--        </tr>-->
            <!--        @endforelse-->
            <!--    </tbody>-->
            <!--</table>-->
            
            <div class="row mb-3">

            
                <div class="col-md-3">
                    <div class="card p-2 text-center">
                        <h6>Directors</h6>
                        <h3>{{ $director ? 1 : 0; }}</h3>
                    </div>
                </div>
            
                <div class="col-md-3">
                    <div class="card p-2 text-center">
                        <h6>Owners</h6>
                        <h3>{{ $owner ? 1 : 0; }}</h3>
                    </div>
                </div>
            
                <div class="col-md-3">
                    <div class="card p-2 text-center">
                        <h6>Members</h6>
                        <h3>{{ $summary['total'] }}</h3>
                    </div>
                </div>
            
            </div>
            
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Referred By</th>
                    </tr>
                </thead>
            
                <tbody>
            
                {{-- Director Section --}}
                <tr class="table-dark">
                    <td colspan="6" style="color:#ffffff !important;"><b>Director</b></td>
                </tr>
            
                <tr>
                    <td>1</td>
                    <td>{{ $director->name ?? '-' }}</td>
                    <td>Director</td>
                    <td>{{ $director->phone ?? '-' }}</td>
                    <td>{{ $director->email ?? '-' }}</td>
                    <td>-</td>
                </tr>
            
                {{-- Members Section --}}
                <tr class="table-dark">
                    <td colspan="6" style="color:#ffffff !important;"><b>Members</b></td>
                </tr>
            
                @forelse($members as $key => $item)
                    <tr>
                        <td>{{ $key + 1 }}</td>
                        <td>{{ $item->user->name ?? '-' }}</td>
                        <td>{{ $item->user->roles->name ?? '-' }}</td>
                        <td>{{ $item->user->phone ?? '-' }}</td>
                        <td>{{ $item->user->email ?? '-' }}</td>
                        <td>{{ $item->referrer->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">No Data Found</td>
                    </tr>
                @endforelse
            
                </tbody>
            </table>
            
        </div>
        </div>
</div>
</section>

@endsection