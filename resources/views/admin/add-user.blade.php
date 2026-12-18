<dialog id="add-user" @if(old('dialog')==='add-user') data-show @endif>
<form method="post" action="{{ route('admin.add-user') }}">@csrf
<input type="hidden" name="dialog" value="add-user">
<h2>Add a user</h2><p>{{ ($preview??false) ? 'This creates a real mobile account and exits the preview.' : 'Create a member account for the mobile app.' }}</p>
@include('admin.notice')
<label>Full name<input name="name" maxlength="60" required value="{{ old('name') }}"></label>
<label>Email address<input name="email" type="email" required value="{{ old('email') }}"></label>
<label>Initial password<input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="At least 8 characters" required></label>
<div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Create user</button></div>
</form></dialog>
