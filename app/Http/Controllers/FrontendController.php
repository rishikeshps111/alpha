<?php

namespace App\Http\Controllers;

use App\Models\AboutPage;
use App\Models\BannerSetting;
use App\Models\CareerLevel;
use App\Models\City;
use App\Models\CmsPage;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Country;
use App\Models\DegreeLevel;
use App\Models\FunctionalArea;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobExperience;
use App\Models\JobShift;
use App\Models\JobSkill;
use App\Models\JobType;
use App\Models\SiteSetting;
use App\Models\State;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\UserCv;
use App\Models\HowItWork;
use App\Models\CtaSetting;
use Illuminate\Http\Request;
use Carbon\Carbon;

class FrontendController extends Controller
{
    public function home(){
        $today = Carbon::today();
        $banner=BannerSetting::first();
        $featured_job=Job::where('featured','Featured')->whereDate('expiry_date', '>=', $today)->take(8)->get();
        $latest_job=Job::whereDate('expiry_date', '>=', $today)->latest()->take(8)->get();
        $testimonial=Testimonial::where('status','Active')->get();
        $candidates = User::where('featured','Featured')->get();
        $company=Company::withCount('jobs')->where('status','Active')->where('featured','Featured')->get();
        $functional=FunctionalArea::where('status','Active')->get();
        $cities=City::where('status','Active')->where('featured','Featured')->withCount('jobs')->get();
        $howItWorks = HowItWork::orderBy('step_number')->get();
        $cta = CtaSetting::first();
        return view('frontend.home',compact('banner','featured_job','latest_job','testimonial','candidates','company','functional','cities','howItWorks','cta'));
    }

    public function aboutus(){
        $about=AboutPage::first();
       return view('frontend.about',compact('about')); 
    }
    
    public function categories(){
        $categories=FunctionalArea::where('status','Active')->get();
         return view('frontend.categories',compact('categories')); 
    }

   public function jobs(Request $request)
    {
    
        $today = Carbon::today();
        $query = Job::query()->where('status','Active')->whereDate('expiry_date', '>=', $today);

        if ($request->filled('types')) {
            $query->whereIn('job_type', $request->types);
        }

        if ($request->filled('experience')) {
            $query->whereIn('job_experience', $request->experience);
        }
        if ($request->filled('shifts')) {
            $query->whereIn('job_shift', $request->shifts);
        }
        if ($request->filled('career')) {
            $query->whereIn('career_level', $request->career);
        }
        if ($request->filled('degree')) {
            $query->whereIn('degree_level', $request->degree);
        }
        if ($request->filled('industry')) {
            $query->whereIn('industry', $request->industry);
        }

        if ($request->filled('skills')) {
            $query->whereHas('skills', function($q) use($request){
                $q->whereIn('job_skills', $request->skills);
            });
        }

        if ($request->filled('functional')) {
            $query->whereIn('functional_area', (array)$request->functional);
        }
        if ($request->filled('company')) {
            $query->whereIn('company_name', (array)$request->company);
        }

        if ($request->filled('postedDate')) {
            switch($request->postedDate) {
                case '1': 
                    $query->where('created_at', '>=', now()->subHour());
                    break;
                case '2': 
                    $query->where('created_at', '>=', now()->subDay());
                    break;
                case '3': 
                    $query->where('created_at', '>=', now()->subDays(7));
                    break;
                case '4': 
                    $query->where('created_at', '>=', now()->subDays(14));
                    break;
                case '5': 
                    $query->where('created_at', '>=', now()->subDays(30));
                    break;
            }
        }

        if ($request->filled('salary_from')) {
            $query->where('salary_from', '>=', $request->salary_from);
        }

        if ($request->filled('salary_to')) {
            $query->where('salary_to', '<=', $request->salary_to);
        }
        
         if ($request->filled('location')) {
            $location = $request->location;
    
            $cityIds = City::where('name', 'like', '%'.$location.'%')->pluck('id')->toArray();
            $stateIds = State::where('name', 'like', '%'.$location.'%')->pluck('id')->toArray();
            $countryIds = Country::where('name', 'like', '%'.$location.'%')->pluck('id')->toArray();
    
            $query->where(function($q) use($cityIds, $stateIds, $countryIds){
                $q->whereIn('city', $cityIds)
                  ->orWhereIn('state', $stateIds)
                  ->orWhereIn('country', $countryIds);
            });
        }
    
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function($q) use($keyword) {
                $q->where('title', 'like', '%'.$keyword.'%')
                  ->orWhereHas('skills', function($q2) use($keyword){
                      $q2->where('job_skills', 'like', '%'.$keyword.'%');
                  });
            });
        }
        
        if ($request->filled('functional_area')) {
            $functionalIds = FunctionalArea::where('name', 'like', '%'.$request->functional_area.'%')->pluck('id')->toArray();
            if(!empty($functionalIds)) {
                $query->whereIn('functional_area', $functionalIds);
            }
        }


        $jobs = $query->paginate(10);

        $types = JobType::where('status','Active')->get();
        $experience = JobExperience::where('status','Active')->get();
        $shifts = JobShift::where('status','Active')->get();
        $career = CareerLevel::where('status','Active')->get();
        $degree = DegreeLevel::where('status','Active')->get();
        $industry = Industry::where('status','Active')->get();
        $skills = JobSkill::where('status','Active')->get();
        $functional = FunctionalArea::where('status','Active')->get();
        $company = Company::where('status','Active')->get();

        if($request->ajax()) {
            return view('frontend.jobs_partial', compact('jobs'))->render();
        }

        return view('frontend.jobs', compact('jobs','types','experience','shifts','career','degree','industry','skills','functional','company')); 
    }


    public function job_detail($id){
        $job=Job::findorFail($id);
        $cvs = [];
        if(auth()->check()){ 
            $user = auth()->user();
            $cvs = UserCv::where('user_id', $user->id)->get();
        }
        $related_jobs = Job::where('functional_area', $job->functional_area)
        ->where('status', 'Active')
        ->where('id', '!=', $job->id)
        ->take(3) 
        ->get();
        return view('frontend.job_detail',compact('job','cvs','related_jobs'));
    }

     public function companies(Request $request){
        $company = Company::query()->where('status', 'Active')->withCount('jobs');

        if ($request->filled('keyword')) {
            $company->where('company_name', 'like', '%' . $request->keyword . '%');
        }

        if ($request->filled('country')) {
            $company->where('country', $request->country);
        }

        if ($request->filled('state')) {
            $company->where('state', $request->state);
        }

        if ($request->filled('city')) {
            $company->where('city', $request->city);
        }

        $company = $company->get();

        $country = Country::where('status','Active')->get();

        if ($request->ajax()) {
            return view('frontend.company_partial', compact('company'))->render();
        }

        return view('frontend.companies', compact('company','country'));
    }

    public function getStates($country_id)
    {
        $states = State::where('country_id', $country_id)
                    ->where('status', 'Active')
                    ->get();

        // Return JSON
        return response()->json($states);
    }

    public function getCities($state_id)
    {
        $cities = City::where('state_id', $state_id)->get();
        return response()->json($cities);
    }
    
    public function searchLocation(Request $request)
    {
        $query = $request->get('q');
    
        if (!$query) {
            return response()->json([]);
        }
    
        // Search in countries, states, and cities
        $countries = Country::where('name', 'like', "%$query%")->get();
        $states = State::where('name', 'like', "%$query%")->get();
        $cities = City::where('name', 'like', "%$query%")->get();
    
        // Merge results
        $results = [];
    
        foreach ($countries as $country) {
            $results[] = ['name' => $country->name];
        }
    
        foreach ($states as $state) {
            $results[] = ['name' => $state->name];
        }
    
        foreach ($cities as $city) {
            $results[] = ['name' => $city->name];
        }
    
        return response()->json($results);
    }

    public function company_detail($id){
         $company = Company::with(['jobs' => function($q){
            $q->where('status','Active');
        }])->findOrFail($id);
        return view('frontend.company_detail', compact('company'));
    }

    public function contactus(){
        $setting=SiteSetting::first();
        return view('frontend.contact',compact('setting'));
    }

     public function contact_store(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:255',
            'number'  => 'nullable|string|max:20',
            'email'   => 'required|email|max:255',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string',
        ]);
        
         $captcha = $request->input('g-recaptcha-response');
        $secret = env('RECAPTCHA_SECRET_KEY');
    
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://www.google.com/recaptcha/api/siteverify");
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'secret' => $secret,
            'response' => $captcha
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
        $response = curl_exec($ch);
        curl_close($ch);
    
        $responseKeys = json_decode($response, true);
    
        if (!$responseKeys['success']) {
            return redirect()->back()->withInput()->with('captcha_error', 'Please verify that you are not a robot.');
        }
       $contact= Contact::create([
            'name'    => $request->name,
            'number'  => $request->number,
            'email'   => $request->email,
            'subject' => $request->subject,
            'message' => $request->message,
        ]);
        
        $adminEmail = 'support@travancorehr.com'; 
        $subject = "New Contact Message Received";
    
        $message = "
        <html>
        <head>
            <title>New Contact Message</title>
        </head>
        <body>
            <p>You have received a new message from the contact form:</p>
            <p><b>Name:</b> {$contact->name}</p>
            <p><b>Email:</b> {$contact->email}</p>
            <p><b>Phone:</b> {$contact->number}</p>
            <p><b>Subject:</b> {$contact->subject}</p>
            <p><b>Message:</b><br>{$contact->message}</p>
            <br>
            <p>Best Regards,<br>Your Website</p>
        </body>
        </html>
        ";
    
        $headers  = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: Travancore HR <jobportal@bioessenza.com>" . "\r\n";
    
        if (!mail($adminEmail, $subject, $message, $headers)) {
            \Log::error("Mail sending failed to: {$adminEmail}");
        }

        return redirect()->back()->with('success', 'Your message has been sent successfully!');
    }

    public function cmspage($slug){
        $cms=CmsPage::where('slug',$slug)->firstOrFail();
        return view('frontend.cmspage',compact('cms'));
    }
    
    public function wfhCmsPage(){
        return view('frontend.wfh-cmspage');
    }

    




}
