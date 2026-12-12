@extends('frontend.layouts.app')
@section('content')

<section class="section-padding border-top">
    <div class="container">
        <div class="row">
            <div class="col-lg-3">
                <button type="button" class="user-sidebar-open" onclick="openNav()"><i
                        class="fa-solid fa-bars-staggered"></i></button>

                <div class="user-dashboard-sidebar user-side-mob userLeftSidebar" id="userLeftSidebar">
                    <button type="button" class="user-sidebar-close" onclick="openNav()"><i
                            class="fa-solid fa-xmark"></i></button>
                    <ul>
                        <li><a href="{{route('account')}}" class=""><i class="fa-solid fa-user"></i> Profile</a></li>
                        <li><a href="{{route('build_resume')}}" class="active"><i class="fa-solid fa-file"></i>Upload
                                Resume</a></li>
                        <li><a href="{{ route('download_default_cv') }}"><i class="fa-solid fa-file-arrow-down"></i>Download CV</a></li>
                        <li><a href="{{route('public_profile',auth()->user()->id)}}"><i class="fa-solid fa-eye"></i>View Public Profile</a></li>
                        <li><a href="{{route('my-job_application')}}"><i class="fa-solid fa-suitcase"></i>My Job Applications</a></li>
                        <li><a href="{{route('my-favourite.jobs')}}"><i class="fa-solid fa-heart"></i>My Favourite Jobs</a></li>
                        <!-- <li><a href="job-alert.html"><i class="fa-solid fa-circle-exclamation"></i>My Job Alerts</a></li> -->
                        <li><a href="#!" data-bs-toggle="modal" data-bs-target="#logout"><i
                                    class="fa-solid fa-right-from-bracket"></i>Logout</a></li>
                    </ul>
                </div>
                <!-- <div class="user-dashboard-sidebar open-to-work">
                        <h3>Open to Work</h3>
                        <label class="switch">
                            <input type="checkbox">
                            <span class="slider"></span>
                        </label>
                    </div> -->
            </div>
            <div class="col-lg-9">
                <div class="container-resume">
                    <h3 class="title-profile">Upload Resume</h3>
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    <div class="profile-container mt--20">
                        <h3 class="title-profile cv-titles">Attached CV <a href="#!" data-bs-toggle="modal"
                                data-bs-target="#cvEditModal" onclick="resetCvModal()">Add New</a></h3>
                        <div class="table-container">
                            <div class="table-over user-table">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>SL No</th>
                                            <th> CV Title</th>
                                            <th>Default CV</th>
                                            <th>Date</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($userCvs as $key => $cv)
                                        <tr id="cvRow{{ $cv->id }}">
                                            <td>{{ $key + 1 }}</td>
                                            <td>{{ $cv->title }}</td>
                                            <td>{{ $cv->is_default }}</td>
                                            <td>{{ $cv->created_at->format('d-m-Y') }}</td>
                                            <td>
                                                <div class="action-box">
                                                    <a href="#!" onclick="editCv({{ $cv->id }})" class="edit" data-bs-toggle="modal" data-bs-target="#cvEditModal">
                                                        <i class="fa-solid fa-edit"></i>
                                                    </a>
                                                    <a href="{{ asset($cv->cv_path) }}" class="download" download>
                                                        <i class="fa-solid fa-download"></i>
                                                    </a>
                                                    <a href="#!" onclick="deleteCv({{ $cv->id }})" class="delete">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>
                {{--<div class="container-resume">
                    <div class="profile-container mt--20">
                        <h3 class="title-profile cv-titles">Projects <a href="#!" onclick="addProject()" data-bs-toggle="modal"
                                data-bs-target="#projectsEditModal">Add New</a></h3>
                        <div class="row mt--20">
                            @foreach($projects as $project)
                            <div class="col-lg-4 mb-3">
                                <div class="profile-projects">
                                    <img src="{{asset($project->project_image)}}" alt="">
                                    <h5>{{$project->project_name}}</h5>
                                    <p>{{$project->start_date}} - {{$project->end_date}} <br>
                                        {{$project->description}}
                                    </p>
                                    <div class="projects-btns">
                                        <a href="#!" onclick="editProject({{ $project->id }})" class="edit" data-bs-toggle="modal"
                                            data-bs-target="#projectsEditModal"><i class="fa-solid fa-edit"></i></a>

                                        <a href="#!"  onclick="deleteProject({{ $project->id }})" class="delete"><i class="fa-solid fa-trash"></i></a>
                                    </div>
                                </div>
                            </div>
                            @endforeach

                        </div>

                    </div>
                </div>
                <div class="container-resume">
                    <div class="profile-container mt--20">
                        <h3 class="title-profile cv-titles">Experience <a href="#!" onclick="addExperience()" data-bs-toggle="modal"
                                data-bs-target="#experienceEditModal">Add New</a></h3>
                        <div class="row mt--20">
                            @foreach($experience as $exp)
                            <div class="col-lg-4 mb-3">
                                <div class="profile-experience">
                                    <h5>{{$exp->title}}</h5>
                                    <p><i class="fa-solid fa-location-dot"></i> {{$exp->cities->name}}, {{$exp->states->name}}</p>
                                    <p><i class="fa-solid fa-building"></i> Axnol Digital solutions</p>
                                    <p><i class="fa-solid fa-calendar"></i> From {{$exp->start_date}} - {{$exp->end_date}}</p>
                                    <div class="projects-btns">
                                        <a href="#!" onclick="editExperience({{ $exp->id }})" class="edit" data-bs-toggle="modal"
                                            data-bs-target="#experienceEditModal"><i
                                                class="fa-solid fa-edit"></i></a>

                                        <a href="#!" onclick="deleteExperience({{ $exp->id }})" class="delete"><i class="fa-solid fa-trash"></i></a>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                            
                        </div>

                    </div>
                </div>
                <div class="container-resume">
                    <div class="profile-container mt--20">
                        <h3 class="title-profile cv-titles">Skills <a href="#!" data-bs-toggle="modal"
                                data-bs-target="#skillsEditModal">Add New</a></h3>
                        <div class="table-container">


                            <div class="table-over user-table">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>SL No</th>
                                            <th> Skills</th>
                                            <th>Years</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($userSkills as $key => $us)
                                        <tr id="skillRow{{ $us->id }}">
                                            <td>{{ $key+1 }}</td>
                                            <td>{{ $us->skill->name ?? '' }}</td>
                                            <td>{{ $us->experience->name ?? '' }}</td>
                                            <td>
                                                <div class="action-box">
                                                    <a href="#!" onclick="editSkill({{ $us->id }})" class="edit" data-bs-toggle="modal" data-bs-target="#skillsEditModal">
                                                        <i class="fa-solid fa-edit"></i>
                                                    </a>
                                                    <a href="#!" onclick="deleteSkill({{ $us->id }})" class="delete">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                       
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>
                <div class="container-resume">
                    <div class="profile-container mt--20">
                        <h3 class="title-profile cv-titles">Educations <a href="#!" data-bs-toggle="modal"
                                data-bs-target="#educationEditModal">Add New</a></h3>
                        <div class="row mt--20">
                            @foreach($userEducations as $key => $edu)
                            <div class="col-lg-4 mb-3" id="educationRow{{ $edu->id }}">
                                <div class="profile-education">
                                    <h5>{{ $edu->degreeLevel->name ?? '' }} - {{ $edu->title }} <br><span>{{ $edu->year }}</span></h5>
                                    <p><i class="fa-solid fa-location-dot"></i> {{ $edu->city->name ?? '' }}, {{ $edu->state->name ?? '' }}</p>
                                    <p><i class="fa-solid fa-graduation-cap"></i> {{ $edu->degreeType->name ?? '' }}</p>
                                    <p><i class="fa-solid fa-school"></i> {{ $edu->institution }}</p>
                                    <div class="projects-btns">
                                        <a href="#!" onclick="editEducation({{ $edu->id }})" class="edit" data-bs-toggle="modal" data-bs-target="#educationEditModal"><i class="fa-solid fa-edit"></i></a>
                                        <a href="#!" onclick="deleteEducation({{ $edu->id }})" class="delete"><i class="fa-solid fa-trash"></i></a>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                            
                        </div>

                    </div>
                </div>
                <div class="container-resume">
                    <div class="profile-container mt--20">
                        <h3 class="title-profile cv-titles">Languages <a href="#!" data-bs-toggle="modal"
                                data-bs-target="#languageEditModal">Add New</a></h3>
                        <div class="table-container">


                            <div class="table-over user-table">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>SL No</th>
                                            <th> Language</th>
                                            <th>Proficiency Level</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($userLanguages as $key => $lang)
                                        <tr id="languageRow{{ $lang->id }}">
                                            <td>{{ $key + 1 }}</td>
                                            <td>{{ $lang->language }}</td>
                                            <td>{{ $lang->proficiency_level }}</td>
                                            <td>
                                                <div class="action-box">
                                                    <a href="#!" onclick="editLanguage({{ $lang->id }})" class="edit" data-bs-toggle="modal" data-bs-target="#languageEditModal">
                                                        <i class="fa-solid fa-edit"></i>
                                                    </a>
                                                    <a href="#!" onclick="deleteLanguage({{ $lang->id }})" class="delete">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach

                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>  --}}
            </div>

        </div>
    </div>
</section>


<!-- Attached CV  -->
<div class="modal fade" id="cvEditModal" tabindex="-1" aria-labelledby="logoutLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg ">
        <div class="modal-content profile-modal-content">

             <form id="cvForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="cv_id" id="cv_id">
            <div class="modal-body">
                <div class="profile-modal">
                    <h3>Attach CV</h3>
                        <div class="row">
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>CV Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control shadow-none" name="title" id="title">
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Is default? <span class="text-danger">*</span></label>
                                    <select name="is_default" id="is_default" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                         <option value="Yes" {{ old('is_default', 'Yes') == 'Yes' ? 'selected' : '' }}>Yes</option>
                                        <option value="No" {{ old('is_default') == 'No' ? 'selected' : '' }}>No</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-12 mb-3">
                                <div class=" profile-field">
                                    <label>Upload CV <span class="text-danger">*</span></label>
                                     <div id="existingCv" class="mb-2"></div>
                                    <input type="file" class="form-control shadow-none inp-file-pd" name="cv" id="cv">
                                </div>
                            </div>

                        </div>
                </div>

            </div>
            <div class="modal-footer-profile">
                <button type="button" data-bs-dismiss="modal">Close</button>
                <button type="submit">Submit</button>

            </div>
            </form>
        </div>
    </div>
</div>



<!-- Project  -->
<div class="modal fade" id="projectsEditModal" tabindex="-1" aria-labelledby="logoutLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg ">
        <div class="modal-content profile-modal-content">
            <form id="projectForm" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="profile-modal">
                        <h3>Projects</h3>


                        <input type="hidden" name="id" id="project_id">
                        <div class="row">
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Project Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control shadow-none" name="project_name" id="project_name">
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Is Currently Ongoing? <span class="text-danger">*</span></label>
                                    <select name="is_ongoing" id="is_ongoing" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        <option value="1">Yes</option>
                                        <option value="0">No</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Project Start Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control shadow-none" name="start_date" id="start_date">
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Project End Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control shadow-none" name="end_date" id="end_date">
                                </div>
                            </div>
                            <div class="col-lg-12 mb-3">
                                <div class=" profile-field">
                                    <label>Project URL <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control shadow-none" name="project_url" id="project_url">
                                </div>
                            </div>
                            <div class="col-lg-12 mb-3">
                                <div class=" profile-field">
                                    <label>Upload Project Image <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control shadow-none inp-file-pd" name="project_image">
                                </div>
                            </div>
                            <div class="col-lg-12 mb-3">
                                <div class=" profile-field">
                                    <label> Project Description <span class="text-danger">*</span></label>
                                    <textarea name="description" id="description" class="form-control shadow-none "></textarea>
                                </div>
                            </div>

                        </div>

                    </div>

                </div>
                <div class="modal-footer-profile">
                    <button type="button" data-bs-dismiss="modal">Close</button>
                    <button type="submit">Submit</button>

                </div>
            </form>
        </div>
    </div>
</div>

<!-- Experenice  -->
<div class="modal fade" id="experienceEditModal" tabindex="-1" aria-labelledby="logoutLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg ">
        <div class="modal-content profile-modal-content">

            <form id="experienceForm" method="POST">
                @csrf
                <input type="hidden" id="exp_id">
            <div class="modal-body">
                <div class="profile-modal">
                    <h3>Experience</h3>
                        <div class="row">
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Experenice Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control shadow-none" name="title" id="title">
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Currently Working? <span class="text-danger">*</span></label>
                                    <select name="currently_working" id="currently_working" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        <option value="Yes">Yes</option>
                                        <option value="No">No</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Experience Start Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control shadow-none" name="start_date" id="start_date">
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Experience End Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control shadow-none" name="end_date" id="end_date">
                                </div>
                            </div>
                            <div class="col-lg-4  mb-3">
                                <div class=" profile-field">
                                    <label>Country <span class="text-danger">*</span></label>
                                    <select name="country" id="country" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        @foreach($country as $count)
                                        <option value="{{$count->id}}" >{{$count->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-4  mb-3">
                                <div class=" profile-field">
                                    <label>State <span class="text-danger">*</span></label>
                                    <select name="state" id="state" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-4  mb-3">
                                <div class=" profile-field">
                                    <label>City <span class="text-danger">*</span></label>
                                    <select name="city" id="city" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-lg-12 mb-3">
                                <div class=" profile-field">
                                    <label> Experenice Description <span class="text-danger">*</span></label>
                                    <textarea name="description" id="description" class="form-control shadow-none "></textarea>
                                </div>
                            </div>

                        </div>
                </div>

            </div>
            <div class="modal-footer-profile">
                <button type="button" data-bs-dismiss="modal">Close</button>
                <button type="submit">Submit</button>

            </div>
            </form>
        </div>
    </div>
</div>






<!-- Skills  -->
<div class="modal fade" id="skillsEditModal" tabindex="-1" aria-labelledby="logoutLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg ">
        <div class="modal-content profile-modal-content">

            <form id="skillsForm" method="POST">
             @csrf
             <input type="hidden" name="skill_user_id" id="skill_user_id">
            <div class="modal-body">
                <div class="profile-modal">
                    <h3>Skills</h3>
                        <div class="row">

                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Select Skills <span class="text-danger">*</span></label>
                                    <select name="skill_id" id="skill_id" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        @foreach($skills as $skill)
                                        <option value="{{$skill->id}}">{{$skill->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Select Experience <span class="text-danger">*</span></label>
                                    <select name="experience_id" id="experience_id" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        @foreach($jobexperience as $exp)
                                        <option value="{{$exp->id}}">{{$exp->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>



                        </div>
                </div>

            </div>
            <div class="modal-footer-profile">
                <button type="button" data-bs-dismiss="modal">Close</button>
                <button type="submit">Submit</button>

            </div>            
            </form>
        </div>
    </div>
</div>


<!-- Educations  -->
<div class="modal fade" id="educationEditModal" tabindex="-1" aria-labelledby="logoutLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg ">
        <div class="modal-content profile-modal-content">

           <form id="educationForm">
                @csrf
                <input type="hidden" name="education_id" id="education_id">
            <div class="modal-body">
                <div class="profile-modal">
                    <h3>Educations</h3>
                        <div class="row">

                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Select Degree Level <span class="text-danger">*</span></label>
                                    <select name="degree_level_id" id="degree_level_id" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        @foreach($degree as $deg)
                                        <option value="{{$deg->id}}">{{$deg->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Select Degree Type <span class="text-danger">*</span></label>
                                    <select name="degree_type_id" id="degree_type_id" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        @foreach($degreetype as $type)
                                        <option value="{{$type->id}}">{{$type->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-12 mb-3">
                                <div class=" profile-field">
                                    <label>Degree Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control shadow-none" name="title" id="title">
                                </div>
                            </div>
                            <div class="col-lg-12 mb-3">
                                <div class=" profile-field">
                                    <label>Select Major Subjects <span class="text-danger">*</span></label>
                                    <select name="major_subject_id" id="major_subject_id" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        @foreach($subjects as $sub)
                                        <option value="{{$sub->id}}">{{$sub->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-4  mb-3">
                                <div class=" profile-field">
                                    <label>Country <span class="text-danger">*</span></label>
                                    <select name="country_id" id="country" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        @foreach($country as $count)
                                        <option value="{{$count->id}}" >{{$count->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-4  mb-3">
                                <div class=" profile-field">
                                    <label>State <span class="text-danger">*</span></label>
                                    <select name="state_id" id="state" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-4  mb-3">
                                <div class=" profile-field">
                                    <label>City <span class="text-danger">*</span></label>
                                    <select name="city_id" id="city" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Institution <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control shadow-none" name="institution" id="institution">
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Select Year <span class="text-danger">*</span></label>
                                    <select name="year" id="year" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        <option value="2026">2026</option>
                                        <option value="2025">2025</option>
                                        <option value="2023">2023</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Degree Result <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control shadow-none" name="degree_result" id="degree_result">
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Select Result Type <span class="text-danger">*</span></label>
                                    <select name="result_type" id="result_type" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        @foreach($resultType as $type)
                                        <option value="{{$type->id}}" >{{$type->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>


                        </div>
                    </form>
                </div>

            </div>
            <div class="modal-footer-profile">
                <button type="button" data-bs-dismiss="modal">Close</button>
                <button type="submit">Submit</button>

            </div>
            </form>
        </div>
    </div>
</div>

<!-- Language  -->
<div class="modal fade" id="languageEditModal" tabindex="-1" aria-labelledby="logoutLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg ">
        <div class="modal-content profile-modal-content">

            <form id="languageForm">
                @csrf
                <input type="hidden" name="language_id" id="language_id">
            <div class="modal-body">
                <div class="profile-modal">
                    <h3>Language</h3>
                        <div class="row">

                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Select Language <span class="text-danger">*</span></label>
                                    <select name="language" id="language" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        <option value="English">English</option>
                                        <option value="Hindi">Hindi</option>
                                        <option value="Arabic">Arabic</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class=" profile-field">
                                    <label>Proficiency Level <span class="text-danger">*</span></label>
                                    <select name="proficiency_level" id="proficiency_level" class="form-select shadow-none">
                                        <option value="">---Select---</option>
                                        <option value="Expert">Expert</option>
                                        <option value="Intermediate">Intermediate</option>
                                        <option value="Beginner">Beginner</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                </div>

            </div>
            <div class="modal-footer-profile">
                <button type="button" data-bs-dismiss="modal">Close</button>
                <button type="submit">Submit</button>

            </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function addProject() {
        $('#projectForm')[0].reset();
        $('#projectForm').attr('action', "{{ route('project.store') }}");
        $('#project_id').val('');
    }
</script>
<script>
    function editProject(id) {
        $.get('/project/edit/' + id, function(data) {

            $('#project_name').val(data.project_name);
            $('#is_ongoing').val(data.is_ongoing);
            $('#start_date').val(data.start_date);
            $('#end_date').val(data.end_date);
            $('#project_url').val(data.project_url);
            $('#description').val(data.description);
            $('#project_id').val(data.id);

            $('#projectForm').attr('action', '/project/update/' + data.id);

            $('#projectsEditModal').modal('show');
        });
    }
</script>

<script>
    function addExperience() {
        $('#experienceForm')[0].reset();
        $('#experienceForm').attr('action', "{{ route('experience.store') }}");
        $('#exp_id').val('');
    }

    function editExperience(id) {
        $.get('/experience/edit/' + id, function (data) {

            $('#title').val(data.title);
            $('#currently_working').val(data.currently_working == 1 ? 'Yes' : 'No');
            $('#start_date').val(data.start_date);
            $('#end_date').val(data.end_date);
            $('#description').val(data.description);

            $('#country').val(data.country);
            $('#state').val(data.state);
            $('#city').val(data.city);

            $('#exp_id').val(data.id);

            $('#experienceForm').attr('action', '/experience/update/' + data.id);

            $('#experienceEditModal').modal('show');
        });
    }
</script>

<script>
function deleteProject(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {

        if (result.isConfirmed) {

            $.ajax({
                url: '/project/delete/' + id,
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function (response) {

                    Swal.fire(
                        'Deleted!',
                        'Project has been deleted.',
                        'success'
                    ).then(() => {
                        location.reload(); // refresh page
                    });

                }
            });

        }
    });
}

    function deleteExperience(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {

        if (result.isConfirmed) {

            $.ajax({
                url: '/experience/delete/' + id,
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function (response) {

                    Swal.fire(
                        'Deleted!',
                        'Experience has been deleted.',
                        'success'
                    ).then(() => {
                        location.reload(); 
                    });

                }
            });

        }
    });
}
</script>

<script>
    // Submit Education Form
$('#educationForm').submit(function(e){
    e.preventDefault();
    let formData = $(this).serialize();
    $.post("{{ route('educations.store') }}", formData, function(data){
        if(data.status==='success'){
            location.reload();
        }
    });
});

// Edit Education
function editEducation(id){
    $.get('/educations/edit/'+id, function(data){
        $('#education_id').val(data.id);
        $('#degree_level_id').val(data.degree_level_id);
        $('#degree_type_id').val(data.degree_type_id);
        $('#title').val(data.title);
        $('#major_subject').val(data.major_subject_id);
        $('#country').val(data.country_id);
        $('#state').val(data.state_id);
        $('#city').val(data.city_id);
        $('#institution').val(data.institution);
        $('#year').val(data.year);
        $('#degree_result').val(data.degree_result);
        $('#result_type').val(data.result_type);
    });
}

// Delete Education
function deleteEducation(id){
    Swal.fire({
        title:'Are you sure?',
        text:"You won't be able to revert this!",
        icon:'warning',
        showCancelButton:true,
        confirmButtonColor:'#3085d6',
        cancelButtonColor:'#d33',
        confirmButtonText:'Yes, delete it!'
    }).then((result)=>{
        if(result.isConfirmed){
            $.ajax({
                url:'/educations/delete/'+id,
                type:'DELETE',
                data:{_token:'{{ csrf_token() }}'},
                success:function(){
                    Swal.fire('Deleted!','Education has been deleted.','success');
                    $('#educationRow'+id).remove();
                }
            });
        }
    });
}
</script>

<script>
$('#skillsForm').submit(function(e){
    e.preventDefault();
    let formData = $(this).serialize();
    $.post("{{ route('skills.store') }}", formData, function(data){
        if(data.status === 'success'){
            location.reload(); 
        }
    });
});

function editSkill(id){
    $.get('/skills/edit/' + id, function(data){
        $('#skill_user_id').val(data.id);
        $('#skill_id').val(data.skill_id);
        $('#experience_id').val(data.experience_id);
    });
}

function deleteSkill(id){
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if(result.isConfirmed){
            $.ajax({
                url:'/skills/delete/'+id,
                type:'DELETE',
                data: {_token:'{{ csrf_token() }}'},
                success:function(data){
                    Swal.fire('Deleted!','Skill has been deleted.','success');
                    $('#skillRow'+id).remove();
                }
            });
        }
    });
}
</script>

<script>
$(document).ready(function(){

    // ✅ Fetch States
    $("#country").change(function () {
        let country_id = $(this).val();

        $("#state").html('<option value="">---Select---</option>');
        $("#city").html('<option value="">---Select---</option>');

        if(country_id){
            $.ajax({
                url: "{{ url('get-states') }}/" + country_id,
                type: "GET",
                success: function (data) {
                    $.each(data, function (key, value) {
                        $("#state").append(`<option value="${value.id}">${value.name}</option>`);
                    });
                }
            });
        }

    });

    // ✅ Fetch Cities
    $("#state").change(function () {
        let state_id = $(this).val();

        $("#city").html('<option value="">---Select---</option>');

        if(state_id){
            $.ajax({
                url: "{{ url('get-cities') }}/" + state_id,
                type: "GET",
                success: function (data) {
                    $.each(data, function (key, value) {
                        $("#city").append(`<option value="${value.id}">${value.name}</option>`);
                    });
                }
            });
        }
    });

});
</script>

<script>
    // Submit Language Form
$('#languageForm').submit(function(e){
    e.preventDefault();
    let formData = $(this).serialize();
    $.post("{{ route('languages.store') }}", formData, function(data){
        if(data.status==='success'){
            location.reload();
        }
    });
});

// Edit Language
function editLanguage(id){
    $.get('/languages/edit/'+id, function(data){
        $('#language_id').val(data.id);
        $('#language').val(data.language);
        $('#proficiency_level').val(data.proficiency_level);
    });
}

// Delete Language
function deleteLanguage(id){
    Swal.fire({
        title:'Are you sure?',
        text:"You won't be able to revert this!",
        icon:'warning',
        showCancelButton:true,
        confirmButtonColor:'#3085d6',
        cancelButtonColor:'#d33',
        confirmButtonText:'Yes, delete it!'
    }).then((result)=>{
        if(result.isConfirmed){
            $.ajax({
                url:'/languages/delete/'+id,
                type:'DELETE',
                data:{_token:'{{ csrf_token() }}'},
                success:function(){
                    Swal.fire('Deleted!','Language has been deleted.','success');
                    $('#languageRow'+id).remove();
                }
            });
        }
    });
}
</script>

<script>
    // Submit CV Form
$('#cvForm').submit(function(e){
    e.preventDefault();
    let formData = new FormData(this);

    $.ajax({
        url: "{{ route('cvs.store') }}",
        type: "POST",
        data: formData,
        contentType: false,
        processData: false,
        success: function(data){
            if(data.status === 'success'){
                location.reload();
            }
        }
    });
});

function resetCvModal() {
    $('#cvForm')[0].reset();         // reset all fields
    $('#cv_id').val('');             // clear hidden ID
    $('#existingCv').html('');       // hide existing CV link

    // set default values
    $('#is_default').val('Yes');     // default Yes
}

function editCv(id){
    $.get("{{ route('cvs.edit', ':id') }}".replace(':id', id), function(data){
        $('#cv_id').val(data.id);
        $('#title').val(data.title);
        $('#is_default').val(data.is_default);

        // Show existing CV
        if(data.cv_file){
            $('#existingCv').html(
                `<a href="${data.cv_url}" target="_blank">View Uploaded CV</a>`
            );
        } else {
            $('#existingCv').html('');
        }
    });
}

// Delete CV
function deleteCv(id){
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result)=>{
        if(result.isConfirmed){
            $.ajax({
                url: "{{ route('cvs.delete', ':id') }}".replace(':id', id),
                type: 'DELETE',
                data: {_token: '{{ csrf_token() }}'},
                success: function(){
                    Swal.fire('Deleted!','CV has been deleted.','success');
                    $('#cvRow'+id).remove();
                }
            });
        }
    });
}
</script>

@endsection
