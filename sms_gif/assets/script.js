// assets/script.js - small client validation
function validateRegister() {
  const u = document.getElementById('username').value.trim();
  const e = document.getElementById('email').value.trim();
  const p = document.getElementById('password').value;
  const c = document.getElementById('confirm_password').value;
  if (!u || !e || !p || !c) {
    alert('Please fill all fields.'); return false;
  }
  if (p.length < 6) { alert('Password must be at least 6 characters.'); return false; }
  if (p !== c) { alert('Passwords do not match.'); return false; }
  return true;
}

function validateLogin() {
  const e = document.getElementById('login_email').value.trim();
  const p = document.getElementById('login_password').value;
  if (!e || !p) { alert('Please fill both fields.'); return false; }
  return true;
}
