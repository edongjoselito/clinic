<style>
.patient-form-wrapper { padding-top: 20px; }

/* ===== Hero ===== */
.form-hero {
    position: relative;
    background: linear-gradient(120deg, #0d47a1 0%, #1565c0 45%, #1e88e5 100%);
    border-radius: 16px;
    padding: 30px 36px;
    margin-bottom: 24px;
    box-shadow: 0 12px 32px rgba(13, 71, 161, 0.28);
    color: #fff;
    overflow: hidden;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}
.form-hero::before {
    content: '';
    position: absolute;
    top: -90px; right: -60px;
    width: 240px; height: 240px;
    border-radius: 50%;
    background: rgba(255,255,255,0.08);
}
.form-hero > * { position: relative; z-index: 1; }
.form-hero h2 {
    color: #fff;
    font-weight: 700;
    font-size: 24px;
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.form-hero p { color: rgba(255,255,255,0.85); margin: 0; font-size: 14px; }
.hero-cta {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 42px;
    padding: 0 18px;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.4);
    border-radius: 10px;
    color: #fff;
    font-weight: 600;
    font-size: 14px;
    text-decoration: none;
    transition: all .2s ease;
}
.hero-cta:hover { background: rgba(255,255,255,0.25); color: #fff; text-decoration: none; }

/* ===== Cards ===== */
.form-card {
    border: 1px solid #edf2f7;
    border-radius: 14px;
    box-shadow: 0 1px 4px rgba(30, 58, 95, 0.03);
    margin-bottom: 24px;
    background: #fff;
}
.form-card .card-header {
    background: #fff;
    border-bottom: 1px solid #f0f4f8;
    padding: 16px 24px;
    border-radius: 14px 14px 0 0;
}
.form-card .card-header h5 {
    margin: 0;
    font-weight: 700;
    color: #1c2b3a;
    font-size: 15px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.section-icon {
    width: 36px;
    height: 36px;
    min-width: 36px;
    background: #e8f4fd;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.section-icon i { color: #1e88e5; font-size: 18px; }
.form-card .card-body { padding: 24px; }

/* ===== Form controls ===== */
.form-group { margin-bottom: 20px; }
.form-row:last-child .form-group { margin-bottom: 0; }
.form-group label {
    font-weight: 600;
    color: #5a6b7d;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}
.form-control {
    height: 44px;
    border: 1px solid #dce4ec;
    border-radius: 10px;
    padding: 0 14px;
    font-size: 14px;
    color: #1c2b3a;
    transition: all 0.2s ease;
}
.form-control:focus { border-color: #1e88e5; box-shadow: 0 0 0 3px rgba(30, 136, 229, 0.1); }
.form-control[readonly] { background: #f7fafd; color: #6c7d8f; }
.form-control:disabled { background: #f7fafd; color: #a5b3c2; }
select.form-control { padding-right: 32px; }
/* Segmented radio (Gender) — same height as inputs */
.segmented {
    display: flex;
    height: 44px;
    border: 1px solid #dce4ec;
    border-radius: 10px;
    overflow: hidden;
    background: #fff;
}
.segmented input { position: absolute; opacity: 0; width: 0; height: 0; }
.segmented label {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    color: #5a6b7d;
    text-transform: none;
    letter-spacing: 0;
    cursor: pointer;
    transition: all .15s;
}
.segmented label i { font-size: 16px; }
.segmented label + input + label { border-left: 1px solid #dce4ec; }
.segmented label:hover { background: #f7fafd; }
.segmented input:checked + label { background: #1e88e5; color: #fff; }
.segmented input:focus-visible + label { box-shadow: inset 0 0 0 2px rgba(30,136,229,.35); }
.form-hint { display: block; font-size: 12.5px; color: #8a9bb0; margin-top: 8px; }
.required::after { content: ' *'; color: #e53935; }

/* ===== Portal toggle ===== */
.form-group label.portal-toggle {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 16px 18px;
    background: #f9fbfd;
    border: 1px solid #edf2f7;
    border-radius: 12px;
    cursor: pointer;
    text-transform: none;
    letter-spacing: 0;
    margin: 0;
    transition: border-color .2s;
}
.portal-toggle:hover { border-color: #c9dcf2; }
.portal-icon {
    width: 40px; height: 40px; min-width: 40px;
    border-radius: 10px;
    background: #e7f7f5;
    color: #11998e;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
}
.portal-text { flex: 1; display: flex; flex-direction: column; gap: 3px; }
.portal-title { font-size: 14px; font-weight: 700; color: #1c2b3a; }
.portal-desc { font-size: 12.5px; color: #8a9bb0; font-weight: 500; line-height: 1.45; }
.portal-toggle .custom-switch { padding-left: 2.75rem; min-height: 1.5rem; }
.portal-toggle .custom-switch .custom-control-label::before { width: 2.5rem; height: 1.4rem; border-radius: 0.7rem; left: -2.75rem; top: 0.05rem; background: #dce4ec; border-color: #dce4ec; }
.portal-toggle .custom-switch .custom-control-label::after { width: calc(1.4rem - 4px); height: calc(1.4rem - 4px); border-radius: 50%; left: calc(-2.75rem + 2px); top: calc(0.05rem + 2px); background: #fff; }
.portal-toggle .custom-switch .custom-control-input:checked ~ .custom-control-label::before { background: #11998e; border-color: #11998e; }
.portal-toggle .custom-switch .custom-control-input:checked ~ .custom-control-label::after { transform: translateX(1.1rem); }

/* ===== Footer actions ===== */
.form-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.form-actions .hint { font-size: 13px; color: #8a9bb0; }
.form-actions .hint span { color: #e53935; }
.form-actions .btns { display: flex; gap: 10px; }
.btn-cancel, .btn-submit {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 40px;
    padding: 0 18px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 14px;
    border: none;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.2s ease;
}
.btn-cancel { background: #f1f5f9; color: #3d4f63; }
.btn-cancel:hover { background: #e3eaf1; color: #1c2b3a; text-decoration: none; }
.btn-submit { background: #1e88e5; color: #fff; }
.btn-submit:hover { background: #1565c0; color: #fff; }

@media (max-width: 767px) {
    .form-hero { padding: 24px 22px; }
    .form-card .card-body { padding: 20px; }
    .form-row .form-group { margin-bottom: 20px; }
}
</style>

<div class="patient-form-wrapper">

<!-- Form Header -->
<div class="form-hero">
    <div>
        <h2><i class="ph ph-user-plus"></i><?= $title; ?></h2>
        <p>Enter patient information to register a new patient</p>
    </div>
    <a href="<?= base_url(); ?>Pages/patient_list" class="hero-cta">
        <i class="ph ph-arrow-left"></i>Back to List
    </a>
</div>

<?= validation_errors(); ?>

<?= form_open('Pages/patient_add/', array('class' => 'patient-form')); ?>

<!-- Personal Information -->
<div class="card form-card">
    <div class="card-header">
        <h5><span class="section-icon"><i class="ph ph-user"></i></span>Personal Information</h5>
    </div>
    <div class="card-body">
        <div class="form-row">
            <div class="form-group col-md-4">
                <label class="required">First Name</label>
                <input required type="text" class="form-control" name="first_name" placeholder="e.g. Maria" autocomplete="given-name" autofocus />
            </div>
            <div class="form-group col-md-4">
                <label>Middle Name</label>
                <input type="text" class="form-control" name="middle_name" placeholder="e.g. Santos" autocomplete="additional-name" />
            </div>
            <div class="form-group col-md-4">
                <label class="required">Last Name</label>
                <input required type="text" class="form-control" name="last_name" placeholder="e.g. Dela Cruz" autocomplete="family-name" />
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-4">
                <label class="required">Birthday</label>
                <input required type="date" id="datepicker" class="form-control" name="birthday" max="<?= date('Y-m-d'); ?>" onchange="calculateAge()" />
            </div>
            <div class="form-group col-md-4">
                <label class="required">Age</label>
                <input required type="number" id="age" name="age" class="form-control" placeholder="Calculated from birthday" readonly tabindex="-1" />
            </div>
            <div class="form-group col-md-4">
                <label class="required">Gender</label>
                <div class="segmented">
                    <input type="radio" value="male" id="genderMale" name="gender" required>
                    <label for="genderMale"><i class="ph ph-gender-male"></i>Male</label>
                    <input type="radio" value="female" id="genderFemale" name="gender">
                    <label for="genderFemale"><i class="ph ph-gender-female"></i>Female</label>
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-4">
                <label class="required">Civil Status</label>
                <select name="civil_status" class="form-control" required>
                    <option value="">Select Status</option>
                    <option value="Single">Single</option>
                    <option value="Married">Married</option>
                    <option value="Live-in">Live-in</option>
                    <option value="Widow/er">Widow/er</option>
                    <option value="Separated">Separated</option>
                    <option value="Divorced">Divorced</option>
                </select>
            </div>
            <div class="form-group col-md-4">
                <label>Contact Number</label>
                <input type="tel" class="form-control" name="contact" placeholder="09XX XXX XXXX" inputmode="tel" autocomplete="tel" />
            </div>
            <div class="form-group col-md-4">
                <label class="required">Email Address</label>
                <input required type="email" class="form-control" name="email" placeholder="name@example.com" autocomplete="email" />
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-4">
                <label class="required">Occupation</label>
                <input required type="text" class="form-control" name="occupation" placeholder="e.g. Teacher" />
            </div>
            <div class="form-group col-md-8">
                <label>Company / Employer</label>
                <input type="text" class="form-control" name="company" placeholder="Optional" />
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-12">
                <label class="portal-toggle" for="portalAccess">
                    <span class="portal-icon"><i class="ph ph-shield-check"></i></span>
                    <span class="portal-text">
                        <span class="portal-title">Patient Portal Access</span>
                        <span class="portal-desc">When enabled, a random password is generated and emailed to the patient so they can view their records online.</span>
                    </span>
                    <input type="hidden" name="portal_access" id="portalAccessValue" value="0">
                    <span class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="portalAccess" onchange="document.getElementById('portalAccessValue').value = this.checked ? 1 : 0">
                        <span class="custom-control-label"></span>
                    </span>
                </label>
            </div>
        </div>
    </div>
</div>

<!-- Address Information -->
<div class="card form-card">
    <div class="card-header">
        <h5><span class="section-icon"><i class="ph ph-map-pin"></i></span>Address Information</h5>
    </div>
    <div class="card-body">
        <div class="form-row">
            <div class="form-group col-md-4">
                <label class="required">Province</label>
                <select required id="province_select" name="province" class="form-control">
                    <option value="">Select Province</option>
                    <?php if(isset($provinces)): ?>
                        <?php foreach($provinces as $province): ?>
                            <option value="<?= htmlentities($province->province, ENT_QUOTES); ?>"><?= htmlentities($province->province); ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="form-group col-md-4">
                <label class="required">City/Municipality</label>
                <select required id="city_select" name="city_mun" class="form-control" disabled>
                    <option value="">Select City/Municipality</option>
                </select>
            </div>
            <div class="form-group col-md-4">
                <label class="required">Barangay</label>
                <select required id="barangay_select" name="barangay" class="form-control" disabled>
                    <option value="">Select Barangay</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-12">
                <label class="required">Sitio</label>
                <input required type="text" class="form-control" name="sitio" placeholder="Street, purok, or sitio" />
            </div>
        </div>
    </div>
</div>

<!-- Submit Buttons -->
<div class="card form-card">
    <div class="card-body">
        <div class="form-actions">
            <div class="hint"><span>*</span> Required fields</div>
            <div class="btns">
                <a href="<?= base_url(); ?>Pages/patient_list" class="btn-cancel"><i class="ph ph-x"></i>Cancel</a>
                <button type="submit" name="submit" class="btn-submit"><i class="ph ph-floppy-disk"></i>Save Patient</button>
            </div>
        </div>
    </div>
</div>

<?= form_close(); ?>

<script>
function calculateAge() {
    var birthday = document.getElementById('datepicker').value;
    var ageField = document.getElementById('age');
    
    if (birthday) {
        var birthDate = new Date(birthday);
        var today = new Date();
        var age = today.getFullYear() - birthDate.getFullYear();
        var monthDiff = today.getMonth() - birthDate.getMonth();
        
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }
        
        ageField.value = age;
    } else {
        ageField.value = '';
    }
}

$(document).ready(function() {
    // Province change handler
    $('#province_select').on('change', function() {
        var province = $(this).val();
        var citySelect = $('#city_select');
        var barangaySelect = $('#barangay_select');
        
        // Reset city and barangay dropdowns
        citySelect.prop('disabled', true).html('<option value="">Select City/Municipality</option>');
        barangaySelect.prop('disabled', true).html('<option value="">Select Barangay</option>');
        
        if (province) {
            $.ajax({
                url: '<?= base_url(); ?>Pages/get_cities',
                type: 'GET',
                data: { province: province },
                dataType: 'json',
                success: function(data) {
                    citySelect.prop('disabled', false);
                    citySelect.html('<option value="">Select City/Municipality</option>');
                    
                    if (data.length > 0) {
                        $.each(data, function(index, city) {
                            citySelect.append('<option value="' + city.city_mun + '">' + city.city_mun + '</option>');
                        });
                    } else {
                        citySelect.append('<option value="" disabled>No cities found for this province</option>');
                        citySelect.prop('disabled', true);
                    }
                },
                error: function() {
                    alert('Error loading cities. Please try again.');
                }
            });
        }
    });
    
    // City change handler
    $('#city_select').on('change', function() {
        var province = $('#province_select').val();
        var cityMun = $(this).val();
        var barangaySelect = $('#barangay_select');
        
        // Reset barangay dropdown
        barangaySelect.prop('disabled', true).html('<option value="">Select Barangay</option>');
        
        if (province && cityMun) {
            $.ajax({
                url: '<?= base_url(); ?>Pages/get_barangays',
                type: 'GET',
                data: { province: province, city_mun: cityMun },
                dataType: 'json',
                success: function(data) {
                    barangaySelect.prop('disabled', false);
                    barangaySelect.html('<option value="">Select Barangay</option>');
                    
                    if (data.length > 0) {
                        $.each(data, function(index, barangay) {
                            barangaySelect.append('<option value="' + barangay.barangay + '">' + barangay.barangay + '</option>');
                        });
                    } else {
                        barangaySelect.append('<option value="" disabled>No barangays found for this city</option>');
                        barangaySelect.prop('disabled', true);
                    }
                },
                error: function() {
                    alert('Error loading barangays. Please try again.');
                }
            });
        }
    });
});
</script>

</div>
