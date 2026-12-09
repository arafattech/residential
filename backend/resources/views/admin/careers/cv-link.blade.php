{{-- The "CV" button of a row in the job applications list: opens the private CV in a new tab. Needs $application. --}}
<a class="btn btn-sm" href="{{ route('admin.job-applications.cv', $application) }}" target="_blank" rel="noopener" title="{{ $application->cv_name ?: 'Download CV' }}"><x-admin.icon name="download"/> CV</a>
