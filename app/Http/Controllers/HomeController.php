<?php

namespace App\Http\Controllers;

use App\Models\CareerLevel;
use App\Models\Country;
use App\Models\DegreeLevel;
use App\Models\DegreeType;
use App\Models\FunctionalArea;
use App\Models\Gender;
use App\Models\Industry;
use App\Models\JobExperience;
use App\Models\JobSkill;
use App\Models\MajorSubject;
use App\Models\MaritalStatus;
use App\Models\UserCv;
use App\Models\UserEducation;
use App\Models\UserExperience;
use App\Models\UserLanguage;
use App\Models\UserProject;
use App\Models\UserSkill;
use App\Models\ResultType;
use App\Models\Notification;
use App\Models\User;
use App\Models\Job;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function account(){
        $user=auth()->user();
        $genders=Gender::where('status','Active')->get();
        $marital=MaritalStatus::where('status',1)->get();
        $experience=JobExperience::where('status',1)->get();
        $career=CareerLevel::where('status',1)->get();
        $industry=Industry::where('status',1)->get();
        $functional=FunctionalArea::where('status',1)->get();
        $country=Country::where('status','Active')->get();
        return view('frontend.user.profile',compact('user','genders','marital','experience','career','industry','functional','country'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        // 1️⃣ Validation
        $request->validate([
            'first_name'       => 'required|string|max:255',
            'last_name'        => 'required|string|max:255',
            'nickname'         => 'nullable|string|max:255',
            'gender'           => 'required',
            'marital_status'   => 'required',
            'email'            => 'required|email|unique:users,email,' . $user->id,
            'phone'            => 'required|digits:10',
            'mobile_no'        => 'nullable|digits:10',
            'dob'              => 'nullable|date',
            'profile_image'    => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'banner_image'     => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'salary_currency'  => 'nullable|string|max:10',
            'current_salary'   => 'nullable|numeric',
            'expected_salary'  => 'nullable|numeric',
            'summary'          => 'nullable|string|max:2000',
        ]);

        $user->first_name       = $request->first_name;
        $user->last_name        = $request->last_name;
        $user->nickname         = $request->nickname;
        $user->gender           = $request->gender;
        $user->marital_status   = $request->marital_status;
        $user->email            = $request->email;
        $user->phone            = $request->phone;
        $user->mobile_no        = $request->mobile_no;
        $user->dob              = $request->dob;
        $user->nationality      = $request->nationality;
        $user->country          = $request->country;
        $user->state            = $request->state;
        $user->city             = $request->city;
        $user->address          = $request->address;

        $user->experience       = $request->experience;
        $user->career_level     = $request->career_level;
        $user->industry         = $request->industry;
        $user->functional_area  = $request->functional_area;
        $user->salary_currency  = $request->salary_currency;
        $user->current_salary   = $request->current_salary;
        $user->expected_salary  = $request->expected_salary;
        $user->summary          = $request->summary;

       if ($request->hasFile('profile_image')) {
            if ($user->profile_image && file_exists(public_path($user->profile_image))) {
                unlink(public_path($user->profile_image));
            }
            $profileImage = $request->file('profile_image');
            $profileName = time() . '_' . $profileImage->getClientOriginalName();
            $profileImage->move(public_path('uploads/profile'), $profileName);
            $user->profile_image = 'uploads/profile/' . $profileName;
        }

        if ($request->hasFile('banner_image')) {
            if ($user->banner_image && file_exists(public_path($user->banner_image))) {
                unlink(public_path($user->banner_image));
            }

            $bannerImage = $request->file('banner_image');
            $bannerName = time() . '_' . $bannerImage->getClientOriginalName();
            $bannerImage->move(public_path('uploads/banner'), $bannerName);
            $user->banner_image = 'uploads/banner/' . $bannerName;
        }
        $user->save();

        return redirect()->back()->with('success', 'Profile updated successfully!');
    }
    
    public function toggleOpenToWork(Request $request)
    {
        $user = auth()->user();
        $user->open_to_work = $request->status; // true or false
        $user->save();
    
        return response()->json(['status' => 'success']);
    }

    public function build_resume(){
        $user=auth()->user();
        $projects=UserProject::get();
        $country=Country::where('status','Active')->get();
        $experience=UserExperience::get();
        $skills=JobSkill::where('status','Active')->get();
        $jobexperience=JobExperience::where('status','Active')->get();
        $userSkills=UserSkill::get();
        $degree=DegreeLevel::where('status','Active')->get();
        $degreetype=DegreeType::where('status','Active')->get();
        $subjects=MajorSubject::where('status','Active')->get();
        $userEducations=UserEducation::get();
        $userLanguages=UserLanguage::get();
        $userCvs =UserCv::where('user_id',$user->id)->get();
        $resultType=ResultType::where('status','Active')->get();
        return view('frontend.user.build_resume',compact('projects','country','experience','skills','jobexperience','userSkills','degree'
        ,'degreetype','subjects','userEducations','userLanguages','userCvs','resultType'));
    }

    public function projectStore(Request $request)
    {
        $request->validate([
            'project_name' => 'required',
            'start_date'   => 'required',
        ]);

        $project = new UserProject();
        $project->user_id = auth()->id();
        $project->project_name = $request->project_name;
        $project->is_ongoing = $request->is_ongoing;
        $project->start_date = $request->start_date;
        $project->end_date = $request->end_date;
        $project->project_url = $request->project_url;
        $project->description = $request->description;

        // Image upload
        if ($request->hasFile('project_image')) {
            $image = $request->file('project_image');
            $name = time().'_'.$image->getClientOriginalName();
            $image->move(public_path('uploads/projects'), $name);
            $project->project_image = 'uploads/projects/'.$name;
        }

        $project->save();

        return back()->with('success','Project added successfully');
    }

    public function projectEdit($id)
    {
        $project = UserProject::find($id);
        return response()->json($project);
    }

    public function projectUpdate(Request $request, $id)
    {
        $project = UserProject::find($id);

        $project->project_name = $request->project_name;
        $project->is_ongoing = $request->is_ongoing;
        $project->start_date = $request->start_date;
        $project->end_date = $request->end_date;
        $project->project_url = $request->project_url;
        $project->description = $request->description;

        if ($request->hasFile('project_image')) {
            if ($project->base_path && file_exists(public_path($project->project_image))) {
                unlink(public_path($project->project_image));
            }

            $image = $request->file('project_image');
            $name = time().'_'.$image->getClientOriginalName();
            $image->move(public_path('uploads/projects'), $name);
            $project->project_image = 'uploads/projects/'.$name;
        }

        $project->save();

        return back()->with('success','Project updated successfully');
    }

    public function projectDelete($id)
    {
        $project = UserProject::find($id);

        if ($project->project_image && file_exists(public_path($project->project_image))) {
            unlink(public_path($project->project_image));
        }

        $project->delete();

        return back()->with('success','Project deleted');
    }

    public function experienceStore(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'start_date' => 'required',
        ]);

        UserExperience::create([
            'user_id' => auth()->id(),
            'title' => $request->title,
            'currently_working' => $request->currently_working == 'Yes' ? 1 : 0,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'country' => $request->country,
            'state' => $request->state,
            'city' => $request->city,
            'description' => $request->description,
        ]);

        return back()->with('success', 'Experience added successfully');
    }

    public function experienceEdit($id)
    {
        $exp = UserExperience::find($id);
        return response()->json($exp);
    }

    public function experienceUpdate(Request $request, $id)
    {
        $exp = UserExperience::find($id);

        $exp->title = $request->title;
        $exp->currently_working = $request->currently_working == 'Yes' ? 1 : 0;
        $exp->start_date = $request->start_date;
        $exp->end_date = $request->end_date;
        $exp->country = $request->country;
        $exp->state = $request->state;
        $exp->city = $request->city;
        $exp->description = $request->description;

        $exp->save();

        return back()->with('success', 'Experience updated successfully');
    }

    public function experienceDelete($id)
    {
        UserExperience::find($id)->delete();
        return back()->with('success', 'Experience deleted');
    }

    public function storeSkill(Request $request)
    {
        $request->validate([
            'skill_id' => 'required|exists:job_skills,id',
            'experience_id' => 'required|exists:job_experiences,id',
        ]);

        UserSkill::updateOrCreate(
            ['user_id' => auth()->id(), 'skill_id' => $request->skill_id],
            ['experience_id' => $request->experience_id]
        );

        return response()->json(['status' => 'success']);
    }

    public function editSkill($id)
    {
        $skill = UserSkill::findOrFail($id);
        return response()->json($skill);
    }

    public function deleteSkill($id)
    {
        $skill = UserSkill::findOrFail($id);
        $skill->delete();

        return response()->json(['status' => 'success']);
    }

    public function storeEducation(Request $request)
    {
        $request->validate([
            'degree_level_id' => 'required|exists:degree_levels,id',
            'degree_type_id' => 'required|exists:degree_types,id',
            'title' => 'required|string',
            'major_subject_id' => 'required|exists:subjects,id',
            'country_id' => 'required|exists:countries,id',
            'institution' => 'required|string',
            'year' => 'required|string',
            'degree_result' => 'required|string',
        ]);

        UserEducation::updateOrCreate(
            ['id' => $request->education_id ?? null],
            [
                'user_id' => auth()->id(),
                'degree_level_id' => $request->degree_level_id,
                'degree_type_id' => $request->degree_type_id,
                'title' => $request->title,
                'major_subject_id' => $request->major_subject_id,
                'country_id' => $request->country_id,
                'state_id' => $request->state_id,
                'city_id' => $request->city_id,
                'institution' => $request->institution,
                'year' => $request->year,
                'degree_result' => $request->degree_result,
                'result_type' => $request->result_type,
            ]
        );

        return response()->json(['status'=>'success']);
    }

    public function editEducation($id)
    {
        $education = UserEducation::findOrFail($id);
        return response()->json($education);
    }

    public function deleteEducation($id)
    {
        $education = UserEducation::findOrFail($id);
        $education->delete();
        return response()->json(['status'=>'success']);
    }

    public function storeLanguage(Request $request)
    {
        $request->validate([
            'language' => 'required|string',
            'proficiency_level' => 'required|in:Expert,Intermediate,Beginner'
        ]);

        UserLanguage::updateOrCreate(
            ['id' => $request->language_id ?? null],
            [
                'user_id' => auth()->id(),
                'language' => $request->language,
                'proficiency_level' => $request->proficiency_level,
            ]
        );

        return response()->json(['status'=>'success']);
    }

    public function editLanguage($id)
    {
        $language = UserLanguage::findOrFail($id);
        return response()->json($language);
    }

    public function deleteLanguage($id)
    {
        $language = UserLanguage::findOrFail($id);
        $language->delete();
        return response()->json(['status'=>'success']);
    }

    public function storeCv(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'cv' => 'required|mimes:pdf,doc,docx|max:2048',
            'is_default' => 'required|in:Yes,No'
        ]);

        if ($request->hasFile('cv')) {
            $file = $request->file('cv');
            $fileName = time().'_'.$file->getClientOriginalName();
            $file->move(public_path('uploads/cv'), $fileName);
            $cvPath = 'uploads/cv/'.$fileName;
        }

        if($request->is_default == 'Yes'){
            UserCv::where('user_id', auth()->id())->update(['is_default' => 'No']);
        }

        UserCv::updateOrCreate(
            ['id' => $request->cv_id ?? null],
            [
                'user_id' => auth()->id(),
                'title' => $request->title,
                'cv_path' => $cvPath ?? null,
                'is_default' => $request->is_default,
            ]
        );

        return response()->json(['status'=>'success']);
    }

    public function editCv($id)
    {
        $cv = UserCv::findOrFail($id);
        return response()->json([
            'id' => $cv->id,
            'title' => $cv->title,
            'is_default' => $cv->is_default,
            'cv_file' => $cv->cv_path, // file name/path
            'cv_url' => asset($cv->cv_path) // adjust path
        ]);
    }

    public function deleteCv($id)
    {
        $cv = UserCv::findOrFail($id);
        $cv->delete();
        return response()->json(['status'=>'success']);
    }
    
    public function downloadDefaultCv()
    {
        $cv = auth()->user()->userCvs()->where('is_default', 'Yes')->first();
    
        if (!$cv) {
            return redirect()->back()->with('error', 'No default CV found!');
        }
    
        $filePath = public_path($cv->cv_path); // adjust path
        return response()->download($filePath, $cv->title.'.pdf'); 
    }


    public function public_profile($id){
        $user=User::findorFail($id);
        $skills=UserSkill::where('user_id',$id)->get();
        $language=UserLanguage::where('user_id',$id)->get();
        $experience=UserExperience::where('user_id',$id)->get();
        $education=UserEducation::where('user_id',$id)->get();
        $projects=UserProject::where('user_id',$id)->get();
        return view('frontend.user.public_profile',compact('user','skills','language','experience','education','projects'));
    }
    
    public function toggleFavourite($id)
    {
        $user = auth()->user();
        
        if (!$user) {
            return response()->json(['status' => 'guest']); // user not logged in
        }
    
        if ($user->favouriteJobs()->where('job_id', $id)->exists()) {
            $user->favouriteJobs()->detach($id); // remove
            return response()->json(['status' => 'removed']);
        } else {
            $user->favouriteJobs()->attach($id); // add
            return response()->json(['status' => 'added']);
        }
    }
    
    public function favourite_job (){
        $user = auth()->user();
        $jobs = $user->favouriteJobs()->with(['type','states','company'])->get();
         return view('frontend.user.favourite_job', compact('jobs'));
    }
    
    
   public function applyJob(Request $request, $id)
    {
        $user = auth()->user();
    
        if (!$user) {
            return response()->json(['message' => 'Login required.'], 401);
        }
    
        if ($user->appliedJobs()->where('job_id', $id)->exists()) {
            return response()->json(['message' => 'You have already applied for this job.'], 422);
        }
    
        $request->validate([
            'cv_id' => 'required_without:cv_file',
            'cv_file' => 'required_without:cv_id|mimes:pdf,doc,docx|max:2048',
            'cover_letter' => 'nullable|string|min:10',
        ], [
            'cv_id.required_without' => 'Please select an existing CV or upload a new one.',
            'cv_file.required_without' => 'Please select an existing CV or upload a new one.',
            // 'cover_letter.required_without' => 'Cover letter is required.',
        ]);
    
        $cvId = $request->cv_id;
    
        if ($request->hasFile('cv_file')) {
            $file = $request->file('cv_file');
            $filename = time().'_'.$file->getClientOriginalName();
            $file->move(public_path('uploads/cv'), $filename);
    
            $cv = UserCv::create([
                'user_id' => $user->id,
                'title' => 'New CV',
                'cv_path' => 'uploads/cv/'.$filename
            ]);
    
            $cvId = $cv->id;
        }
    
        $user->appliedJobs()->attach($id, [
            'cv_id' => $cvId,
            'cover_letter' => $request->cover_letter,
            'created_at' => now(),
        ]);
        
        $application = \DB::table('job_applications')
        ->where('user_id', $user->id)
        ->where('job_id', $id)
        ->latest()
        ->first();
    
        Notification::create([
            'user_id' => $user->id,
            'job_id' => $id,
            'job_application_id' => $application->id,
            'message' => $user->first_name . ' applied for a job',
        ]);
        
         $job = Job::find($id);
        $jobTitle = $job->title ?? 'the position';
        $companyName = 'Travancore HR';
        $website = 'https://bioessenza.com/travancore/';
    
        // Email to candidate
        $toCandidate = $user->email;
        $subjectCandidate = "Application Received – {$jobTitle} Position";
        $messageCandidate = "
            Hi {$user->first_name},<br><br>
            Thank you for applying for the position of <strong>{$jobTitle}</strong> at {$companyName}.<br><br>
            We have successfully received your application. Our hiring team is currently reviewing your qualifications and experience.<br><br>
            If your profile matches our requirements, you will receive status notification further.<br><br>
            Best Regards,<br>
            {$companyName}<br>
            <a href='{$website}'>{$website}</a>
        ";
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: {$companyName} <jobportal@bioessenza.com>" . "\r\n";
    
        mail($toCandidate, $subjectCandidate, $messageCandidate, $headers);
    
        // Email to admin
        $adminEmail = 'support@travancorehr.com'; 
        $subjectAdmin = "New Job Application – {$jobTitle}";
        $messageAdmin = "
            Hi ,<br><br>
            {$user->first_name} ({$user->email}) has applied for <strong>{$jobTitle}</strong>.<br><br>
            Check the admin panel for details and review the application.<br><br>
            Best Regards,<br>
            {$companyName}<br>
            <a href='{$website}'>{$website}</a>
        ";
        mail($adminEmail, $subjectAdmin, $messageAdmin, $headers);
    
        return response()->json(['message' => 'Applied successfully!']);
    }
    
    public function job_application(){
        $user = auth()->user();
        $jobs = $user->appliedJobs()->with(['type','states','cities','company'])->get();
        
        return view('frontend.user.job_application', compact('jobs'));
    }



}
