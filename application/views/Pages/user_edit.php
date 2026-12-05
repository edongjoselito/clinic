                        <!-- start page title -->
                        <div class="row">
                            <div class="col-12">
                                <div class="page-title-box">
                                
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>
                        <!-- end page title -->


                            <div class="col-lg-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h4 class="header-title mb-4"><?= $title; ?></h4>

                                        <?= validation_errors(); ?>

                                        <?= form_open('Pages/user_update/'.$data->id); ?>

                                        <div class="form-row">
                                                <div class="form-group col-md-6">
                                                    <label for="inputUsername" class="col-form-label">First Name</label>
                                                    <input type="text" required value="<?= htmlentities($data->first_name, ENT_QUOTES); ?>" name="fname" class="form-control">
                                                </div>
                                        </div>
                                        <div class="form-row">
                                                <div class="form-group col-md-6">
                                                    <label for="inputUsername" class="col-form-label">Middle Name</label>
                                                    <input type="text" required value="<?= htmlentities($data->middle_name, ENT_QUOTES); ?>" name="mname" class="form-control">
                                                </div>
                                        </div>
                                        <div class="form-row">
                                                <div class="form-group col-md-6">
                                                    <label for="inputUsername" class="col-form-label">Last Name</label>
                                                    <input type="text" required value="<?= htmlentities($data->last_name, ENT_QUOTES); ?>" name="lname" class="form-control">
                                                </div>
                                        </div>


                                        <div class="form-row">
                                                <div class="form-group col-md-6">
                                                    <label for="inputUsername" class="col-form-label">Username</label>
                                                    <input type="text" required value="<?= htmlentities($data->username, ENT_QUOTES); ?>" name="username" class="form-control">
                                                </div>
                                                <input type="hidden" name="id" value="<?= $data->id; ?>" />
                                        </div>        

                                        
                                      
                                        <div class="form-row">

                                                <div class="form-group col-md-6">
                                                    <label for="inputPosition" class="col-form-label">Position</label>
                                                    <select id="inputState" name="position" class="form-control">
                                                    <?php
                                                        $user_position = array("Admin", "secretary");
                                                         foreach($user_position as $row){
                                                          echo "<option ";
                                                          if($data->position == $row){echo ' selected ';}
                                                          echo " value='";
                                                          echo $row;
                                                          echo "'>";
                                                          echo $row."</option>\n";
                                                         }
                                                      ?>

                                                    </select>
                                                </div>
                                        </div>

                                        <div class="form-row">
                                                <div class="form-group col-md-6">
                                                    <label for="inputSpecialty" class="col-form-label">Medical Specialty (Optional)</label>
                                                    <select id="inputSpecialty" name="specialty_id" class="form-control">
                                                        <option value="">-- No Specialty --</option>
                                                        <?php if(isset($specialties)): ?>
                                                            <?php 
                                                            $current_category = '';
                                                            foreach($specialties as $specialty):
                                                                if($specialty->category != $current_category):
                                                                    if($current_category != '') echo "</optgroup>";
                                                                    $current_category = $specialty->category;
                                                                    $category_label = ucwords(str_replace('_', ' ', $current_category));
                                                                    echo "<optgroup label='$category_label'>";
                                                                endif;
                                                            ?>
                                                                <option value="<?= (int) $specialty->id; ?>" <?= isset($data->specialty_id) && $data->specialty_id == $specialty->id ? 'selected' : ''; ?>><?= htmlentities($specialty->name); ?></option>
                                                            <?php endforeach; ?>
                                                            <?php if($current_category != '') echo "</optgroup>"; ?>
                                                        <?php endif; ?>
                                                    </select>
                                                    <small class="form-text text-muted">Select medical specialty if applicable</small>
                                                </div>
                                        </div>

                                        <?php if(isset($is_superadmin) && $is_superadmin): ?>
                                        <div class="form-row">
                                            <div class="form-group col-md-6">
                                                <label for="inputClinic" class="col-form-label">Assign to Clinic</label>
                                                <select id="inputClinic" name="clinic_id" class="form-control">
                                                    <option value="">-- Select Clinic --</option>
                                                    <?php foreach($clinics as $clinic): ?>
                                                        <option value="<?= $clinic->id; ?>" <?= $data->clinic_id == $clinic->id ? 'selected' : ''; ?>>
                                                            <?= htmlentities($clinic->name); ?> (<?= htmlentities($clinic->code); ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <small class="form-text text-muted">Change which clinic this user belongs to</small>
                                            </div>
                                        </div>
                                        <?php endif; ?>

                                        <div class="form-group">
                                                    <input type="submit" name="submit" value="Update User" class="btn btn-primary waves-effect waves-light mr-1" />
                                                
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                <!-- end card -->
                            </div>
                            <!-- end col -->
                        </div>
                        <!-- end row -->