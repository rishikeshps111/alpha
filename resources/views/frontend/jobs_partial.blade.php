  <h3>{{ $jobs->total() }} Jobs Found 
    <span>Showing Jobs: {{ $jobs->firstItem() ?? 0 }} - {{ $jobs->lastItem() ?? 0 }} of {{ $jobs->total() }}</span>
</h3>
<div class="row">
    @forelse($jobs as $job)
    <div class="col-xl-4 col-lg-4 col-md-6 mb-4-cs">
        <div class="featured-box job-card" data-url="{{ route('job_detail', $job->id) }}" style="cursor: pointer;">
            <div class="job-top-box">
                <i class="fa-solid fa-suitcase"></i>
                <p>{{ $job->type->name ?? '' }}</p>
                <a href="javascript:void(0)" 
                   class="btn-circle-cs favourite-btn" 
                   data-id="{{ $job->id }}">
                   <i class="fa fa-heart {{ auth()->check() && auth()->user()->favouriteJobs->contains($job->id) ? 'text-danger' : '' }}"></i>
                </a>
            </div>
            <h3><a href="{{route('job_detail',$job->id)}}">{{ $job->title }}</a></h3>
            <p class="job-loc"><i class="fa-solid fa-location-dot"></i>{{ $job->cities->name }}</p>
             @if($job->experience)
                <p  style="margin:0px !important"><strong><i class="fa-solid fa-briefcase"></i> </strong> {{ $job->experience->name }}</p>
            @endif
               <div class="job-skill-p">
                   <!-- Skills -->
            @if($job->skill())
                <p><strong><i class="fa-solid fa-laptop-code"></i> </strong>
                    @foreach($job->skill() as $skill)
                        <span class="badge bg-light text-dark">{{ $skill->name }}</span>
                    @endforeach
                </p>
            @endif
               </div>

            
            <div class="job-box-bottom">
                @if($job->company->company_logo ?? false)
                <img src="{{ asset($job->company->company_logo) }}" alt="">
                @endif
                <div>
                    <h6>{{ $job->company->company_name ?? 'Company' }}</h6>
                    <p>{{ $job->created_at->format('M d, Y') }}</p>
                </div>
            </div>
             <a href="{{route('job_detail',$job->id)}}" class="ap-now-btn">Apply Now</a>
        </div>
    </div>
    @empty
    <p>No jobs found.</p>
    @endforelse
</div>