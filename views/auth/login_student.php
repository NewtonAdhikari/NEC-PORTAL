<div class="card">
    <h2 style="font-size:22px;">Student Login</h2>
    <p class="text-secondary">Access your dashboard, notes, practice and examinations.</p>
    <form method="post" action="<?= e(url('/login')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="login_as" value="student">
        <div class="form-group">
            <label for="username">Username <span class="req">*</span></label>
            <input class="form-control" type="text" id="username" name="username" value="<?= e(old('username')) ?>" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password <span class="req">*</span></label>
            <div class="password-toggle">
                <input class="form-control" type="password" id="password" name="password" required>
                <button type="button" class="toggle-btn" data-toggle-password="password">Show</button>
            </div>
        </div>
        <button class="btn btn-primary btn-block btn-lg" type="submit">Login</button>
        <p class="form-hint mt-2 text-center">Accounts are created by your administrator. No public registration.</p>
        <div class="text-center">
    		<p class="form-hint">Forgot your password? Contact the administrator.</p>
  			  <a href="mailto:dev@newtonadhikari.cc.cd?subject=Student%20Password%20Reset%20Request"
 			      class="btn btn-outline-primary btn-sm">
 		       <i class="fas fa-envelope"></i> Request Password Reset
  			  </a>
  		   <p class="form-hint mt-2">
    	    <small>Support: dev@newtonadhikari.cc.cd</small>
   		   </p>
		</div>
    </form>
</div>
