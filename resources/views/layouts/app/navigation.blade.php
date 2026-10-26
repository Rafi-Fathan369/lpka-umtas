@if($navigationRole === 'super_admin')
    @include('layouts.app.admin-navigation')
@elseif($navigationRole === 'mahasiswa')
    @include('layouts.app.student-navigation')
@else
    @include('layouts.app.reviewer-navigation')
@endif
