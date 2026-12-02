@if(session('success'))<div class="alert alert-success"><i class="fas fa-check-circle mr-1"></i>{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
