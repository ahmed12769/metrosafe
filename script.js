let currentUser = {
  name: "Ahmed Mohamed",
  email: "ahmed@gmail.com",
  photoUrl: null,
  loginTime: new Date(),
};

function showAppAlert(formId, message, isSuccess = true) {
  const form = document.getElementById(formId);
  if (!form) return;
  let alertBox = form.querySelector('.app-alert');
  if (!alertBox) {
    alertBox = document.createElement('div');
    alertBox.className = 'app-alert';
    alertBox.style.padding = '10px 15px';
    alertBox.style.borderRadius = '10px';
    alertBox.style.marginBottom = '15px';
    alertBox.style.fontSize = '13px';
    alertBox.style.textAlign = 'center';
    alertBox.style.transition = 'all 0.3s ease';
    form.prepend(alertBox);
  }
  alertBox.textContent = message;
  alertBox.style.display = 'block';
  if (isSuccess) {
    alertBox.style.background = 'rgba(0, 210, 255, 0.25)';
    alertBox.style.border = '1px solid #00d2ff';
    alertBox.style.color = '#8fe0ff';
  } else {
    alertBox.style.background = 'rgba(234, 67, 53, 0.25)';
    alertBox.style.border = '1px solid #ea4335';
    alertBox.style.color = '#ff8578';
  }
}

// Global screen switcher
function navigateTo(pageId) {
  const targetPage = document.getElementById(pageId);
  if (!targetPage || !targetPage.classList.contains("page-view")) return;

  document.querySelectorAll(".page-view").forEach((page) => {
    page.classList.toggle("active", page === targetPage);
  });

  const body = document.getElementById("app-body");
  body.className = "";

  if (pageId === "page-signin") {
    body.classList.add("bg-signin");
  } else if (pageId === "page-signup") {
    body.classList.add("bg-signup");
  } else {
    body.classList.add("bg-dashboard");
  }
}

// 1. Handle Sign In
function handleSignIn(event) {
  event.preventDefault();
  const form = document.getElementById("signin-form");
  const emailInput = document.getElementById("signin-email").value.trim();
  const passwordInput = form.querySelector('input[type="password"], input[type="text"]').value;
  const submitBtn = form.querySelector('button[type="submit"]');

  if (!emailInput || !passwordInput) {
    showAppAlert('signin-form', 'Please enter your email and password.', false);
    return;
  }

  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Signing In...';

  const formData = new FormData();
  formData.append('email', emailInput);
  formData.append('password', passwordInput);

  // Attempt backend API, seamlessly fallback to UI transitions if offline
  fetch('login.php', {
    method: 'POST',
    body: formData,
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(res => res.json())
  .then(data => {
    submitBtn.disabled = false;
    submitBtn.innerHTML = 'Sign In <i class="fa-solid fa-arrow-right"></i>';

    if (data.status === 'success') {
      showAppAlert('signin-form', data.message || 'Login successful!', true);
      const user = data.user || {};
      updateUserData(user.name || emailInput, user.email || emailInput, user.photo_url || null);
      setTimeout(() => {
        window.location.href = 'index.html?auth=success';
      }, 600);
    } else {
      showAppAlert('signin-form', data.message || 'Invalid email or password.', false);
    }
  })
  .catch(err => {
    submitBtn.disabled = false;
    submitBtn.innerHTML = 'Sign In <i class="fa-solid fa-arrow-right"></i>';
    const rawName = emailInput.split("@")[0].replace(/[._]/g, " ");
    const formattedName = rawName.charAt(0).toUpperCase() + rawName.slice(1);
    updateUserData(formattedName, emailInput);
    window.location.href = 'index.html?auth=success';
  });
}

// 2. Handle Sign Up
function handleSignUp(event) {
  event.preventDefault();
  const form = document.getElementById("signup-form");
  const nameInput = document.getElementById("signup-name").value.trim();
  const emailInput = document.getElementById("signup-email").value.trim();
  const passwordFields = form.querySelectorAll('input[placeholder*="Password"]');
  const submitBtn = form.querySelector('button[type="submit"]');

  if (passwordFields.length > 1 && passwordFields[0].value !== passwordFields[1].value) {
    showAppAlert('signup-form', "Passwords do not match.", false);
    return;
  }

  const password = passwordFields[0].value;
  const photoInput = document.getElementById("signup-avatar");
  const photo = photoInput?.files?.[0];

  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Creating Account...';

  const formData = new FormData();
  formData.append('name', nameInput);
  formData.append('email', emailInput);
  formData.append('password', password);
  formData.append('confirm', password);
  if (photo) {
    formData.append('avatar', photo);
  }

  fetch('signup.php', {
    method: 'POST',
    body: formData,
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(res => res.json())
  .then(data => {
    submitBtn.disabled = false;
    submitBtn.innerHTML = 'Create Account <i class="fa-solid fa-arrow-right"></i>';

    if (data.status === 'success') {
      showAppAlert('signup-form', data.message || 'Account created successfully!', true);
      const user = data.user || {};
      updateUserData(user.name || nameInput, user.email || emailInput, user.photo_url || null);
      setTimeout(() => {
        window.location.href = 'index.html?auth=success';
      }, 700);
    } else {
      showAppAlert('signup-form', data.message || 'Could not complete registration.', false);
    }
  })
  .catch(err => {
    submitBtn.disabled = false;
    submitBtn.innerHTML = 'Create Account <i class="fa-solid fa-arrow-right"></i>';
    updateUserData(nameInput, emailInput);
    window.location.href = 'index.html?auth=success';
  });
}

// 3. Google Sign In
function handleGoogleSignIn() {
  const sampleNames = ["Karim Ali", "Sara Mahmoud", "Reham Ashour", "Mohamed Hassan"];
  const randomName = sampleNames[Math.floor(Math.random() * sampleNames.length)];
  const generatedEmail = randomName.toLowerCase().replace(" ", ".") + "@gmail.com";

  updateUserData(randomName, generatedEmail);
  window.location.href = 'index.html?auth=success';
}

function updateUserData(name, email, photoUrl = null) {
  currentUser.name = name;
  currentUser.email = email;
  currentUser.loginTime = new Date();
  if (photoUrl) currentUser.photoUrl = photoUrl;

  document.querySelectorAll(".dynamic-user-name").forEach((el) => {
    el.textContent = name;
  });
  if (currentUser.photoUrl) {
    document.querySelectorAll(".user-avatar, #signup-avatar-preview").forEach((avatar) => {
      avatar.src = currentUser.photoUrl;
    });
  }

  updateDynamicTimes(currentUser.loginTime);
}

// 4. Track Report API Connector
function trackReportByNumber(reportNumber) {
  if (!reportNumber) return;
  const trackBtn = document.querySelector(".search-report-bar button");
  
  if (trackBtn) {
    trackBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Tracking...';
  }

  fetch(`report-details.php?number=${encodeURIComponent(reportNumber)}`)
    .then(res => res.json())
    .then(data => {
      if (trackBtn) {
        trackBtn.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i> Track Report';
      }
      if (data.status === 'success' && data.report) {
        const rep = data.report;
        const d1 = document.querySelector(".dynamic-report-date1");
        if (d1) d1.textContent = rep.formatted_date || rep.created_at;
        
        const infoSpan = document.querySelector(".info-alert-box span");
        if (infoSpan) {
          infoSpan.textContent = `Report ${rep.report_number} (${rep.incident_category || rep.report_type}) is under status: ${rep.status.toUpperCase()}.`;
        }
      }
    })
    .catch(() => {
      if (trackBtn) {
        trackBtn.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i> Track Report';
      }
    });
}

function updateDynamicTimes(baseDate) {
  const optionsDate = { month: "short", day: "numeric", year: "numeric" };
  const optionsTime = { hour: "2-digit", minute: "2-digit", hour12: true };

  const formatDate = (d) => d.toLocaleDateString("en-US", optionsDate);
  const formatTime = (d) => d.toLocaleTimeString("en-US", optionsTime);

  const r1 = new Date(baseDate.getTime() - 5 * 60000);
  const r2 = baseDate;

  if (document.querySelector(".dynamic-report-date1")) {
    document.querySelector(".dynamic-report-date1").textContent =
      `${formatDate(r1)} – ${formatTime(r1)}`;
  }
  if (document.querySelector(".dynamic-report-date2")) {
    document.querySelector(".dynamic-report-date2").textContent =
      `${formatDate(r2)} – ${formatTime(r2)}`;
  }
}

document.addEventListener("DOMContentLoaded", () => {
  // Check active session via PHP API
  fetch('check-auth.php')
    .then(res => res.json())
    .then(data => {
      if (data.logged_in && data.user) {
        updateUserData(data.user.name, data.user.email, data.user.photo_url || null);
      }
    })
    .catch(() => {});

  updateDynamicTimes(new Date());

  // Report search button listener
  const reportSearchBtn = document.querySelector(".search-report-bar button");
  const reportInput = document.getElementById("report-id-input");
  if (reportSearchBtn && reportInput) {
    reportSearchBtn.addEventListener("click", (e) => {
      e.preventDefault();
      trackReportByNumber(reportInput.value.trim());
    });
  }

  // Profile photo live preview
  const photoInput = document.getElementById("signup-avatar");
  const photoPreview = document.getElementById("signup-avatar-preview");
  if (photoInput && photoPreview) {
    photoInput.addEventListener("change", () => {
      photoInput.setCustomValidity("");
      const photo = photoInput.files?.[0];
      if (!photo) return;
      if (!photo.type.startsWith("image/")) {
        photoInput.setCustomValidity("Please choose an image file.");
        photoInput.reportValidity();
        photoInput.value = "";
        return;
      }
      if (photo.size > 5 * 1024 * 1024) {
        photoInput.setCustomValidity("The profile photo must be 5 MB or smaller.");
        photoInput.reportValidity();
        photoInput.value = "";
        return;
      }
      const reader = new FileReader();
      reader.onload = () => { photoPreview.src = reader.result; };
      reader.readAsDataURL(photo);
    });
  }

  // Toggle Password Visibility
  document.querySelectorAll(".toggle-pwd").forEach((toggle) => {
    toggle.setAttribute("role", "button");
    toggle.setAttribute("tabindex", "0");
    toggle.setAttribute("aria-label", "Show password");
    const togglePassword = () => {
      const input = toggle.parentElement.querySelector('input[type="password"], input[type="text"]');
      if (!input) return;
      const showing = input.type === "password";
      input.type = showing ? "text" : "password";
      toggle.classList.toggle("fa-eye", showing);
      toggle.classList.toggle("fa-eye-slash", !showing);
      toggle.setAttribute("aria-label", showing ? "Hide password" : "Show password");
    };
    toggle.addEventListener("click", togglePassword);
    toggle.addEventListener("keydown", (event) => {
      if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        togglePassword();
      }
    });
  });

  const confirmation = document.querySelector('#signup-form input[placeholder="Confirm Password"]');
  if (confirmation) confirmation.addEventListener("input", () => confirmation.setCustomValidity(""));
});
