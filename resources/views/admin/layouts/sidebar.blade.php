@php
  $site = App\Models\SiteSetting::first();
@endphp
<!-- ======= Sidebar ======= -->
<aside id="sidebar" class="sidebar">
  <div class="sidebar-blur">
    <div class="sidebar-cont">
      <div class="app-logo">
        <a href="{{route('admin.dashboard')}}" class="logo d-flex align-items-center">
          @if($site->logo)
            <img src="{{asset($site->logo)}}" alt="">
          @endif
          <!-- <span class="d-none d-lg-block">LOGO</span> -->
        </a>
      </div>

      @if(Auth::guard('admin')->check() && Auth::guard('admin')->user()->role)
          <ul class="sidebar-nav" id="sidebar-nav">

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : 'collapsed' }}"
                href="{{route('admin.dashboard')}}">
                <i class="fa-solid fa-gauge"></i>
                <span>Dashboard</span>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.profile') ? 'active' : 'collapsed' }}"
                href="{{route('admin.profile')}}">
                <i class="fa-solid fa-user-shield"></i>
                <span>Profile</span>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.lucky-draw.*') ? '' : 'collapsed' }}" data-bs-target="#lucky-draw-nav" data-bs-toggle="collapse" href="#">
                <i class="fa-solid fa-ticket"></i><span>Lucky Draw</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="lucky-draw-nav" class="nav-content collapse sub-menu {{ request()->routeIs('admin.lucky-draw.*') ? 'show' : '' }}" data-bs-parent="#sidebar-nav">
                <li><a href="{{ route('admin.lucky-draw.settings') }}" class="{{ request()->routeIs('admin.lucky-draw.settings') || request()->routeIs('admin.lucky-draw.games.update') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Lucky Draw Settings</span></a></li>
                <li><a href="{{ route('admin.lucky-draw.index') }}" class="{{ request()->routeIs('admin.lucky-draw.index', 'admin.lucky-draw.show', 'admin.lucky-draw.participants') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Manage Lucky Draw</span></a></li>
                <li><a href="{{ route('admin.lucky-draw.winners-history') }}" class="{{ request()->routeIs('admin.lucky-draw.winners-history') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Winners History</span></a></li>
              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.follow-up.*') ? '' : 'collapsed' }}" data-bs-target="#follow-up-nav" data-bs-toggle="collapse" href="#">
                <i class="fa-solid fa-user-plus"></i><span>Follow Up</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="follow-up-nav" class="nav-content collapse sub-menu {{ request()->routeIs('admin.follow-up.*') ? 'show' : '' }}" data-bs-parent="#sidebar-nav">
                <li><a href="{{ route('admin.follow-up.admins.index') }}" class="{{ request()->routeIs('admin.follow-up.admins.*') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Manage Admin</span></a></li>
                <li><a href="{{ route('admin.follow-up.files.index') }}" class="{{ request()->routeIs('admin.follow-up.files.*') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>File Upload</span></a></li>
                <li><a href="{{ route('admin.follow-up.passcode.index') }}" class="{{ request()->routeIs('admin.follow-up.passcode.*') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Manage Passcode</span></a></li>
              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ 
                              request()->routeIs('admin.users.index') ||
        request()->routeIs('admin.users.create') ||
        request()->routeIs('admin.roles.index')
        ? '' : 'collapsed' }}" data-bs-target="#user-nav" data-bs-toggle="collapse" href="#">
                <i class="fa-solid fa-users"></i><span>User Management </span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="user-nav" class="nav-content collapse sub-menu {{ 
                request()->routeIs('admin.users.index') ||
        request()->routeIs('admin.users.create') ||
        request()->routeIs('admin.roles.index') ? 'show' : '' 
            }}" data-bs-parent="#sidebar-nav">
                <li>
                  <a href="{{route('admin.users.index')}}"
                    class="{{ request()->routeIs('admin.admin-users.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>List Users </span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.users.create')}}"
                    class="{{ request()->routeIs('admin.admin-users.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Add User</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.roles.index')}}"
                    class="{{ request()->routeIs('admin.roles.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Role Management</span>
                  </a>
                </li>


              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.registration-app.*') ? 'active' : 'collapsed' }}" data-bs-target="#registration-app-nav" data-bs-toggle="collapse" href="#">
                <i class="fa-solid fa-clipboard-user"></i><span>Registration App</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="registration-app-nav" class="nav-content collapse sub-menu {{ request()->routeIs('admin.registration-app.*') ? 'show' : '' }}" data-bs-parent="#sidebar-nav">
                <li><a href="{{ route('admin.registration-app.index') }}" class="{{ request()->routeIs('admin.registration-app.index') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Registrations</span></a></li>
                <li><a href="{{ route('admin.registration-app.create') }}" class="{{ request()->routeIs('admin.registration-app.create') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Add Registration</span></a></li>
              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.recruitment-app.*') ? 'active' : 'collapsed' }}" href="{{ route('admin.recruitment-app.index') }}">
                <i class="fa-solid fa-address-book"></i><span>Recruitment App</span>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ 
                              request()->routeIs('admin.sessions.index') ||
        request()->routeIs('admin.sessions.create') ||
        request()->routeIs('admin.sessions.edit') ||
        request()->routeIs('admin.sessions.urls') ||
        request()->routeIs('admin.sessions.prime-meeting') ||
        request()->routeIs('admin.sessions.prime-meetings.*') ||
        request()->routeIs('admin.sessions.morning-meeting-links') ||
        request()->routeIs('admin.discussion-sessions.index') ||
        request()->routeIs('admin.discussion-sessions.create') ||
        request()->routeIs('admin.discussion-sessions.edit') ||
        request()->routeIs('admin.discussion-sessions.urls') ||
        request()->routeIs('admin.supplements-alarms.index') ||
        request()->routeIs('admin.supplements-alarms.create') ||
        request()->routeIs('admin.supplements-alarms.edit')
        ? '' : 'collapsed' }}" data-bs-target="#session-nav" data-bs-toggle="collapse" href="#">
                <i class="fa-solid fa-calendar-check me-2"></i><span>Session Management</span><i
                  class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="session-nav"
                class="nav-content collapse sub-menu {{ request()->routeIs('admin.sessions.index') || request()->routeIs('admin.sessions.create') || request()->routeIs('admin.sessions.edit') || request()->routeIs('admin.sessions.urls') || request()->routeIs('admin.sessions.prime-meeting') || request()->routeIs('admin.sessions.prime-meetings.*') || request()->routeIs('admin.sessions.morning-meeting-links') || request()->routeIs('admin.discussion-sessions.index') || request()->routeIs('admin.discussion-sessions.create') || request()->routeIs('admin.discussion-sessions.edit') || request()->routeIs('admin.discussion-sessions.urls') || request()->routeIs('admin.supplements-alarms.index') || request()->routeIs('admin.supplements-alarms.create') || request()->routeIs('admin.supplements-alarms.edit') ? 'show' : '' }}"
                data-bs-parent="#sidebar-nav">
                <li>
                  <a href="{{route('admin.sessions.index')}}"
                    class="{{ request()->routeIs('admin.sessions.index') || request()->routeIs('admin.sessions.create') || request()->routeIs('admin.sessions.edit') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Training Session Setup</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.discussion-sessions.index')}}"
                    class="{{ request()->routeIs('admin.discussion-sessions.index') || request()->routeIs('admin.discussion-sessions.create') || request()->routeIs('admin.discussion-sessions.edit') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Discussion Session Setup</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.sessions.prime-meeting')}}"
                    class="{{ request()->routeIs('admin.sessions.prime-meeting') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Prime meeting link</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.sessions.prime-meetings.index')}}"
                    class="{{ request()->routeIs('admin.sessions.prime-meetings.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Morning Meeting Link</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.sessions.morning-meeting-links')}}"
                    class="{{ request()->routeIs('admin.sessions.morning-meeting-links') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Special meeting link</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.supplements-alarms.create')}}"
                    class="{{ request()->routeIs('admin.supplements-alarms.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Add Supplements Alarm</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.supplements-alarms.index')}}"
                    class="{{ request()->routeIs('admin.supplements-alarms.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>List Supplements Alarm</span>
                  </a>
                </li>

              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.attendance.index') ? 'active' : 'collapsed' }}"
                href="{{route('admin.attendance.index')}}">
                <i class="fa-solid fa-user-check me-2"></i>
                <span>Attendance Management</span>
              </a>
            </li>



            <!--<li class="nav-item">-->
            <!--  <a class="nav-link collapsed" data-bs-target="#tracking-nav" data-bs-toggle="collapse" href="#">-->
            <!--   <i class="fa-solid fa-people-group me-2"></i><span>Team Tracking</span><i class="bi bi-chevron-down ms-auto"></i>-->
            <!--  </a>-->
            <!--  <ul id="tracking-nav" class="nav-content collapse sub-menu " data-bs-parent="#sidebar-nav">-->
            <!--    <li>-->
            <!--      <a href="{{route('admin.team.tracking')}}" class="">-->
            <!--        <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Tree View</span>-->
            <!--      </a>-->
            <!--    </li>-->
            <!--    <li>-->
            <!--      <a href="" class="">-->
            <!--        <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Downline Reports</span>-->
            <!--      </a>-->
            <!--    </li>-->

            <!--  </ul>-->
            <!--</li>-->

            <!-- <li class="nav-item">
              <a class="nav-link " data-bs-target="#content-nav" data-bs-toggle="collapse" href="#">
                <i class="fa-solid fa-folder-open me-2"></i><span>Content Management</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="content-nav" class="nav-content collapse sub-menu " data-bs-parent="#sidebar-nav">
                <li>
                  <a href="" class="">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Videos</span>
                  </a>
                </li>
                <li>
                  <a href="" class="">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Documents(PDF)</span>
                  </a>
                </li>
                <li>
                  <a href="" class="">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Links</span>
                  </a>
                </li>

              </ul>
            </li> -->
            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.mux-videos.*') ? '' : 'collapsed' }}"
                data-bs-target="#videos-nav" data-bs-toggle="collapse" href="#">
                <i class="fa-solid fa-film me-2"></i><span>Videos</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="videos-nav"
                class="nav-content collapse sub-menu {{ request()->routeIs('admin.mux-videos.*') ? 'show' : '' }}"
                data-bs-parent="#sidebar-nav">
                <li>
                  <a href="{{ route('admin.mux-videos.create') }}"
                    class="{{ request()->routeIs('admin.mux-videos.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Upload Video</span>
                  </a>
                </li>
                <li>
                  <a href="{{ route('admin.mux-videos.index') }}"
                    class="{{ request()->routeIs('admin.mux-videos.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>All Videos</span>
                  </a>
                </li>
              </ul>
            </li>

            <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.independent-alarm.*') ? 'active' : 'collapsed' }}" href="{{ route('admin.independent-alarm.index') }}"><i class="bi bi-alarm"></i><span>Independent Daily Alarm</span></a></li>
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.daily-levels.*') ? 'active' : 'collapsed' }}" href="{{ route('admin.daily-levels.index') }}"><i class="bi bi-list-check"></i><span>365 Days and Experience</span></a></li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.content.index') ? 'active' : 'collapsed' }}"
                href="{{route('admin.content.index')}}">
                <i class="fa-solid fa-folder-open me-2"></i><span>Content Management</span>
              </a>
            </li>

            <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.announcement-notices.*') ? 'active' : 'collapsed' }}" href="{{ route('admin.announcement-notices.index') }}"><i class="bi bi-bell"></i><span>Announcement Notifications</span></a></li>
            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.announcements.*') ? 'active' : 'collapsed' }}"
                href="{{ route('admin.announcements.index') }}">
                <i class="fa-solid fa-bullhorn me-2"></i>
                <span>Announcements</span>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.display.index') || request()->routeIs('admin.display.create') || request()->routeIs('admin.display.edit')
        ? '' : 'collapsed' }}" data-bs-target="#photo-display-1-nav" data-bs-toggle="collapse"
                href="#">
                <i class="fa-solid fa-images me-2"></i><span>Photo Display 1</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="photo-display-1-nav"
                class="nav-content collapse sub-menu {{ request()->routeIs('admin.display.index') || request()->routeIs('admin.display.create') || request()->routeIs('admin.display.edit') ? 'show' : '' }}"
                data-bs-parent="#sidebar-nav">
                <li>
                  <a href="{{route('admin.display.create')}}"
                    class="{{ request()->routeIs('admin.display.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Add Photo Display</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.display.index')}}"
                    class="{{ request()->routeIs('admin.display.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>List Photo Display</span>
                  </a>
                </li>
              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.display2.index') || request()->routeIs('admin.display2.create') || request()->routeIs('admin.display2.edit')
        ? '' : 'collapsed' }}" data-bs-target="#photo-display-2-nav" data-bs-toggle="collapse"
                href="#">
                <i class="fa-solid fa-images me-2"></i><span>Photo Display 2</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="photo-display-2-nav"
                class="nav-content collapse sub-menu {{ request()->routeIs('admin.display2.index') || request()->routeIs('admin.display2.create') || request()->routeIs('admin.display2.edit') ? 'show' : '' }}"
                data-bs-parent="#sidebar-nav">
                <li>
                  <a href="{{route('admin.display2.create')}}"
                    class="{{ request()->routeIs('admin.display2.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Add Photo Display</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.display2.index')}}"
                    class="{{ request()->routeIs('admin.display2.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>List Photo Display</span>
                  </a>
                </li>
              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.catalog-gallery.index') || request()->routeIs('admin.catalog-gallery.create') || request()->routeIs('admin.catalog-gallery.edit')
        ? '' : 'collapsed' }}" data-bs-target="#catalog-gallery-nav" data-bs-toggle="collapse"
                href="#">
                <i class="fa-solid fa-images me-2"></i><span>Catalog Gallery</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="catalog-gallery-nav"
                class="nav-content collapse sub-menu {{ request()->routeIs('admin.catalog-gallery.index') || request()->routeIs('admin.catalog-gallery.create') || request()->routeIs('admin.catalog-gallery.edit') ? 'show' : '' }}"
                data-bs-parent="#sidebar-nav">
                <li>
                  <a href="{{route('admin.catalog-gallery.create')}}"
                    class="{{ request()->routeIs('admin.catalog-gallery.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Add Catalog Gallery</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.catalog-gallery.index')}}"
                    class="{{ request()->routeIs('admin.catalog-gallery.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>List Catalog Gallery</span>
                  </a>
                </li>
              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.day-reminders.*') ? 'active' : 'collapsed' }}"
                href="{{ route('admin.day-reminders.index') }}">
                <i class="fa-solid fa-calendar-day me-2"></i>
                <span>Day Reminder</span>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.banners.index') || request()->routeIs('admin.banners.create') || request()->routeIs('admin.banners.show') || request()->routeIs('admin.banners.template-settings')
        ? '' : 'collapsed' }}" data-bs-target="#banner-management-nav" data-bs-toggle="collapse"
                href="#">
                <i class="fa-solid fa-id-card me-2"></i><span>Banner Management</span><i
                  class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="banner-management-nav"
                class="nav-content collapse sub-menu {{ request()->routeIs('admin.banners.index') || request()->routeIs('admin.banners.create') || request()->routeIs('admin.banners.show') || request()->routeIs('admin.banners.template-settings') ? 'show' : '' }}"
                data-bs-parent="#sidebar-nav">
                <li>
                  <a href="{{ route('admin.banners.create') }}"
                    class="{{ request()->routeIs('admin.banners.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Create Banner</span>
                  </a>
                </li>
                <li>
                  <a href="{{ route('admin.banners.index') }}"
                    class="{{ request()->routeIs('admin.banners.index') || request()->routeIs('admin.banners.show') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>List Banners</span>
                  </a>
                </li>
                <li>
                  <a href="{{ route('admin.banners.template-settings') }}"
                    class="{{ request()->routeIs('admin.banners.template-settings') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Banner Template Settings</span>
                  </a>
                </li>
              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.flash-news.index') ? 'active' : 'collapsed' }}"
                href="{{ route('admin.flash-news.index') }}">
                <i class="fa-solid fa-bolt me-2"></i>
                <span>Flash News</span>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.cms.index') || request()->routeIs('admin.cms.create') || request()->routeIs('admin.cms.social-media')
        ? '' : 'collapsed' }}" data-bs-target="#cms-nav" data-bs-toggle="collapse" href="#">
                <i class="fa-solid fa-file"></i><span>CMS</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="cms-nav"
                class="nav-content collapse sub-menu {{ request()->routeIs('admin.cms.index') || request()->routeIs('admin.cms.create') || request()->routeIs('admin.cms.social-media') ? 'show' : '' }}"
                data-bs-parent="#sidebar-nav">
                <li>
                  <a href="{{route('admin.cms.index')}}"
                    class="{{ request()->routeIs('admin.cms.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>List CMS Pages </span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.cms.create')}}"
                    class="{{ request()->routeIs('admin.cms.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Add New CMS Page</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.cms.social-media')}}"
                    class="{{ request()->routeIs('admin.cms.social-media') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Social Media Icons</span>
                  </a>
                </li>

                {{-- <li>
                  <a href="{{route('admin.about.edit')}}"
                    class="{{ request()->routeIs('admin.about.edit') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>About Us Page</span>
                  </a>
                </li> --}}

              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.notifications.create') || request()->routeIs('admin.notifications.logs')
        ? '' : 'collapsed' }}" data-bs-target="#notification-nav" data-bs-toggle="collapse" href="#">
                <i class="fa-solid fa-bell"></i><span>Notifications</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="notification-nav"
                class="nav-content collapse sub-menu {{ request()->routeIs('admin.notifications.create') || request()->routeIs('admin.notifications.logs') ? 'show' : '' }}"
                data-bs-parent="#sidebar-nav">
                <li>
                  <a href="{{route('admin.notifications.create')}}"
                    class="{{ request()->routeIs('admin.notifications.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Send Notification</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.notifications.logs')}}"
                    class="{{ request()->routeIs('admin.notifications.logs') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Notification Logs</span>
                  </a>
                </li>

              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.reports.index') || request()->routeIs('admin.reports.create') || request()->routeIs('admin.reports.edit') || request()->routeIs('admin.danger_zone.report')
        ? '' : 'collapsed' }}" data-bs-target="#report-nav" data-bs-toggle="collapse" href="#">
                <i class="fa-solid fa-chart-line me-2"></i><span>Reports</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="report-nav"
                class="nav-content collapse sub-menu {{ request()->routeIs('admin.reports.index') || request()->routeIs('admin.reports.create') || request()->routeIs('admin.reports.edit') || request()->routeIs('admin.danger_zone.report') ? 'show' : '' }}"
                data-bs-parent="#sidebar-nav">
                <li>
                  <a href="{{route('admin.reports.create')}}"
                    class="{{ request()->routeIs('admin.reports.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Create Report</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.reports.index')}}"
                    class="{{ request()->routeIs('admin.reports.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>View Report</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.danger_zone.report')}}"
                    class="{{ request()->routeIs('admin.danger_zone.report') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Danger Zone Report</span>
                  </a>
                </li>

              </ul>
            </li>


            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.country.index') ||
        request()->routeIs('admin.states.index') ||
        request()->routeIs('admin.city.index') ||
        request()->routeIs('admin.levels.index') ||
        request()->routeIs('admin.lines.index')
        ? '' : 'collapsed' }}" data-bs-target="#settings-nav" data-bs-toggle="collapse" href="#">
                <i class="fa-solid fa-gear me-2"></i><span>Settings</span><i class="bi bi-chevron-down ms-auto"></i>
              </a>
              <ul id="settings-nav" class="nav-content collapse sub-menu {{ 
                request()->routeIs('admin.country.index') || request()->routeIs('admin.states.index') ||
        request()->routeIs('admin.city.index') ||
        request()->routeIs('admin.levels.index') ||
        request()->routeIs('admin.lines.index') ? 'show' : '' 
            }}" data-bs-parent="#sidebar-nav">
                <!-- <li>
                   <a href="{{route('admin.types.index')}}" class="{{ request()->routeIs('admin.types.index') ? 'active' : 'collapsed' }}">
                     <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Type</span>
                   </a>
                 </li>
                 <li>
                   <a href="" class="">
                     <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Staff Roles</span>
                   </a>
                 </li>
                 <li>
                   <a href="" class="">
                     <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Manage Levels</span>
                   </a>
                 </li>
                 <li>
                   <a href="" class="">
                     <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Manage Line</span>
                   </a>
                 </li>
                   <li>
                   <a href="" class="">
                     <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Manage Call Session</span>
                   </a>
                 </li>
                   <li>
                   <a href="" class="">
                     <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Manage Call Remainder</span>
                   </a>
                 </li>
                   <li>
                   <a href="{{route('admin.work-videos.index')}}" class="{{ request()->routeIs('admin.work-videos.index') ? 'active' : 'collapsed' }}">
                     <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Manage Work Videos</span>
                   </a>
                 </li> -->
                <li><a href="{{ route('admin.settings.general') }}" class="{{ request()->routeIs('admin.settings.general') ? 'active' : 'collapsed' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Branding</span></a></li>
                <li>
                  <a href="{{route('admin.country.index')}}"
                    class="{{ request()->routeIs('admin.country.index') ? 'active' : 'collapsed' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Country Management</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.states.index')}}"
                    class="{{ request()->routeIs('admin.states.index') ? 'active' : 'collapsed' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>State Management</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.city.index')}}"
                    class="{{ request()->routeIs('admin.city.index') ? 'active' : 'collapsed' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>District Management</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.levels.index')}}"
                    class="{{ request()->routeIs('admin.levels.index') ? 'active' : 'collapsed' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Level Management</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.lines.index')}}"
                    class="{{ request()->routeIs('admin.lines.index') ? 'active' : 'collapsed' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Line Management</span>
                  </a>
                </li>
                <li>
                  <a href="{{route('admin.session.settings')}}"
                    class="{{ request()->routeIs('admin.session.settings') ? 'active' : 'collapsed' }}">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Session Settings</span>
                  </a>
                </li>

              </ul>
            </li>

            <li class="nav-item">
              <a href="{{ route('admin.logout') }}" class="nav-link collapsed"
                onclick="event.preventDefault(); this.closest('form').submit();">
                <i class="fa-solid fa-right-from-bracket me-1"></i>
                <span>Logout</span>
              </a>

              <form action="{{ route('admin.logout') }}" method="POST" class="d-none">
                @csrf
              </form>
            </li>

          </ul>
      @endif

    </div>
  </div>


</aside>
