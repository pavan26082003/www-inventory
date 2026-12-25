<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        body {

            background-color: #ffffff;
            line-height: 1.5;
        }

        .col-sm-2 {
            color: black;
            font-size: 15px;
        }

        input {
            font-size: 15px;
            color: black;
            width: 220px;
            height: 30px;
            background-color: #e4e5fd;
            border: 1px solid rgb(0, 0, 0);
            font-family: 'Courier New', Courier, monospace;
            border-radius: 5px;

        }

        #brandlogo {
            font-size: 15px;
        }

        textarea {
            width: 220px;
            height: 80px;
            font-size: 15px;
            color: black;
            background-color: #e4e5fd;
            border: 1px solid rgb(0, 0, 0);
            font-family: 'Courier New', Courier, monospace;
            border-radius: 5px;
        }

        select {
            width: 220px;
            height: 30px;
            font-size: 15px;
            color: black;
            background-color: #e4e5fd;
            border: 1px solid rgb(0, 0, 0);
        }

        small {
            color: rgb(112, 112, 112);
        }



        #imageContainer {
  width: 40%;
  height: 40%;
  margin-top: 10px;
}

#displayedImage {
  width: 100%;
  height: 100%;
  object-fit: cover; /* Ensures the image covers the container */
}

        
    </style>
</head>

<body>
    <?php echo form_open_multipart(get_uri("items/saveapi"), array("id" => "file-form", "class" => "general-form", "role" => "form")); ?>
    <div id="items-dropzone" class="post-dropzone">
        <div id="items-dropzone" class="post-dropzone">
            <div class="modal-body clearfix">
                <div class="container-fluid">
                    <input type="hidden" name="id" value="<?php echo $id; ?>" />

                    <form id="myForm" action="items.php" name="myForm" onsubmit="return validateForm()" method="post" enctype="multipart/form-data">
                        <h4 style="text-align: center; font-size: 30px; color: green;">PRODUCT INFORMATION</h4>
                        <br><br>
                        <div class="commandname">



                            <div class="form-group">
                                <label class="col-sm-2" for="productname">Product Name:<span
                                        style="color: red;">*</span></label>
                                <small>Ex : Fan/Cooker.....</small>
                                <div class="col-sm-4">
                                    <span style="color: red;" id="producterror"></span>
                       <input type="text" class="form-control" value="<?php echo $category; ?>" id="productname" name="productname" readonly>
                                </div>
                            </div>

 <!--div class="form-group">
        <label class="col-sm-2" for="imageUpload">Device Image:</label>
        <small>Ex : Image of Device</small>
        <div class="col-sm-2">
            <input type="file" class="form-control" id="imageUpload" name="imageUpload" accept="image/*" onchange="changeImage(this)">
            <img id="imageUpload-preview" src="#" alt="imageUpload Preview" alt="Displayed Image" style="display: none; max-width: 100px; max-height: 100px;">
        </div>
    </div-->


                            <div class="form-group">
                                <label class="col-sm-2" for="brandname">Brand Name:<span style="color: red;">*</span></label>
                                <small>Ex : Efactor</small>
                                <div class="col-sm-4">
                                    <input type="text" class="form-control"  value="<?php echo $brand; ?>" id="brandname" name="brandname" readonly>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-2" for="modelname">Model Name:<span style="color: red;">*</span></label>
                                <small>Ex : Efact V1.0</small>
                                <div class="col-sm-2">
                                    <p class="error product-error"></p>
                                    <input type="text" class="form-control"  value="<?php echo $modelno; ?>" id="modelname" name="modelname" readonly>
                                </div>
                            </div>
                            
                              <div class="form-group">
                                <label class="col-sm-2" for="pwd">Date:<span style="color: red;">*</span></label>
                                <div class="col-sm-2">
                                    <input type="date" class="form-control" id="date" name="date">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-2" for="pwd">Page Number:<span
                                        style="color: red;">*</span></label>
                                <small>Ex : 1/2/3.....</small>
                                <div class="col-sm-2">
                                    <input type="text" class="form-control" id="numberofpages" name="numberofpages">
                                </div>
                            </div>
                            
                             <div class="form-group">
                                <label class="col-sm-2" for="Sequence">Sequence no:<span
                                        style="color: red;">*</span></label>
                                <small>Ex : 1/2/3.....</small>
                                <div class="col-sm-2">
                                    <input type="text" class="form-control" id="Sequence" name="Sequence">
                                </div>
                            </div>

                            <div class="form-group">
            <label class="col-sm-2" for="pagenames">Page names:<span style="color: red;">*</span></label>
            <small>Ex: Fan Page</small>
            <div class="col-sm-2">
                <input type="text" class="form-control" id="pagenames" name="pagenames" onchange="validatePageName()">
            </div>
        </div>


                        
                                  <!--div class="form-group">
        <label class="col-sm-2" for="brandlogo">Brand Logo:</label>
        <small>Ex : Logo of brand</small>
        <div class="col-sm-2">
            <input type="file" class="form-control" id="brandlogo" name="brandlogo" accept="image/*" onchange="showImagePreview(this)">
            <img id="brandlogo-preview" src="#" alt="Brand Logo Preview" style="display: none; max-width: 100px; max-height: 100px;">
        </div>
    </div-->



                            <div class="form-group">
                                <label class="col-sm-2" for="productdescription">Product Description:</label>
                                <small>Ex : About Product</small>
                                <div class="col-sm-10">
                                    <textarea class="form-control" id="productdescription"
                                        placeholder="Product Description" name="productdescription" rows="4"></textarea>
                                    <small class="text-muted">Max 300 words</small>
                                </div>








                                <!--?php echo form_open(get_uri("items/saveapi"), array("id" => "file-form", "class" => "general-form", "role" => "form")); ?-->
                                <div id="items-dropzone" class="post-dropzone">

                                    <div class="modal-body clearfix">
                                        <div class="container-fluid">
                                            <input type="hidden" name="id" value="<?php echo $id; ?>" />

                                            <h4 style="text-align: center; font-size: 30px; color: green;">COMMAND FRAME
                                            </h4>


                                            <h2 style="font-size: 25px;">Command Frame Information</h2>



                                            <br><br>
                                            <div class="commandname">

                                                <div class="form-group">
                                                    <label class=" col-sm-2" for="cmd_parametername">Parameter Name</label>
                                                    <small>Ex : Speed,Power....</small>
                                                    <div class="col-sm-4">
                                                        <p class="error product-error"></p>
                                                        <input type="text" class="form-control" id="cmd_parametername"
                                                            name="cmd_parametername">
                                                    </div>
                                                </div>



                                                <div class="form-group">
                                                    <label class="col-sm-2" for="pwd">Command Data Flow
                                                        Direction</label>
                                                    <div class="col-sm-4">
                                                        <select class="form-control" id="cmd_data_flow_direction"
                                                            name="cmd_data_flow_direction">
                                                            <option value="App/Server to Device" selected>App/Server to
                                                                Device
                                                            </option>
                                                            <option value="Device to App/Server">Device to App/Server
                                                            </option>
                                                        </select>
                                                    </div>
                                                </div>





                                                <div class="form-group">
                                                    <label class="col-sm-2" for="pwd">Frame Type</label>
                                                    <div class="col-sm-4">
                                                        <select class="form-control" id="cmd_frametype"
                                                            name="cmd_frametype">
                                                            <option value="COMMAND" selected>COMMAND</option>
                                                            <option value="RESPONSE">RESPONSE</option>
                                                            <option value="ERROR">ERROR</option>
                                                        </select>
                                                    </div>
                                                </div>



                                                <div class="form-group">

                                                    <label class=" col-sm-2" for="pwd">Frame size in bytes</label>
                                                    <small>Ex : 1,2,3,4....</small>
                                                    <div class="col-sm-2">
                                                        <input type="text" class="form-control"
                                                            id="cmd_framesizeinbytes" name="cmd_framesizeinbytes">
                                                    </div>
                                                </div>


                                                <div class="form-group">
                                                    <label class=" col-sm-2" for="pwd">No of rows</label>
                                                    <small>Ex : 1,2,3,4....</small>
                                                    <div class="col-sm-2">
                                                        <input type="text" class="form-control" id="cmd_noofrows"
                                                            name="cmd_noofrows" oninput="updateTable()">
                                                    </div>
                                                </div>




                                                <div class="form-group">
                                                    <label class="col-sm-2" for="pwd">Frame Trigger</label>
                                                    <div class="col-sm-4">
                                                        <select class="form-control" id="cmd_frametrigger"
                                                            name="cmd_frametrigger">
                                                            <option value="None" selected>None</option>
                                                            <option value="INCOMING FRAME">INCOMING FRAME</option>
                                                            <option value="Toggle Switch">Toggle Switch</option>
                                                            <option value="Slider">Slider</option>
                                                            <option value="Brightness Slider">Brightness Slider</option>
                                                             <option value="Airflow Slider">Airflow Slider</option>
                                                            <option value="CCT Slider">CCT Slider</option>
                                                            <option value="Saturation Slider">Saturation Slider</option>
                                                            <option value="Hue Slider">Hue Slider</option>
                                                             <option value="Hue Slider Custom">Hue Slider Custom</option>
                                                            <option value="Hue Circle">Hue Circle</option>
                                                            <option value="Push Button">Push Button (Big)</option>
                                                            <option value="Drop Down">Drop Down</option>
                                                            <option value="Trigger">Trigger</option>
                                                            <option value="Display">Display</option>
                                                            <option value="Button">Button</option>
                                                            <option value="Auto Trigger With Timer">Auto Trigger With Timer</option>
                                                            <option value="Toast Display">Toast Display</option>

                                                        </select>
                                                    </div>
                                                </div>


                                               <div class="form-group">
                                                    <label class="col-sm-2" for="pwd">Multiple UI</label>
                                                    <div class="col-sm-4">
                                                        <select class="form-control" id="cmd_multipleui"
                                                            name="cmd_multipleui">
                                                            <option value="false">false</option>
                                                            <option value="true">true</option>
                                                            
                                                        </select>
                                                    </div>
                                                </div>


 


                                               <div class="form-group">
                                                    <label class="col-sm-2" for="pwd">Trigger UI</label>
                                                    <div class="col-sm-4">
                                                        <select class="form-control" id="cmd_triggerui" name="cmd_triggerui">
                                                            <option value="false">false</option>
                                                            <option value="true">true</option>
                                                            
                                                        </select>
                                                    </div>
                                                </div>


          


                                                <div class="form-group">
                                                    <label class=" col-sm-2" for="pwd">Voice Command</label>
                                                    <small>Ex : Yes/No</small>
                                                    <div class="col-sm-2">
                                                        <input type="text" class="form-control" id="cmd_voicecommand"
                                                            name="cmd_voicecommand">
                                                    </div>
                                                </div>

                                                <div class="form-group">
                                                    <label class=" col-sm-2" for="pwd">Voice control Instruction
                                                        text</label>
                                                    <small>Ex : turn on Fan</small>
                                                    <div class="col-sm-2">
                                                        <input type="text" class="form-control"
                                                            id="cmd_voice_control_instruction_text"
                                                            name="cmd_voice_control_instruction_text">
                                                    </div>
                                                </div>


                                                <div class="form-group">
                                                    <label class="col-sm-2" for="productdescription">Remarks (if
                                                        any)</label>
                                                    <div class="col-sm-10">
                                                        <textarea class="form-control" id="cmd_appnotification"
                                                            placeholder="Product Description" name="cmd_appnotification"
                                                            rows="4"></textarea>
                                                        <small class="text-muted">Max 200 words</small>
                                                    </div>
                                                </div>

                                            </div>


                                            <div class="table-responsive">
                                                <div style="overflow-x: auto;">


                                                    <table id="additionalTable" class="table">
                                                        <thead>
                                                            <tr>
                                                                <th>S.No</th>
                                                                <th>Start Byte position</th>
                                                                <th>End Byte position</th>
                                                                <th>Field Description</th>
                                                                <th>Number of Bytes</th>
                                                                <th>Bit Size</th>
                                                                <th>Data Type</th>
                                                                <th>Value Definition</th>
                                                                <th>Display Value (Min)</th>
                                                                <th>Display Value (Max)</th>
                                                                <th>Value in Hex (Min)</th>
                                                                <th>Value in Hex (Max)</th>
                                                                <th>UI Type</th>
                                                                <th>UI ID</th>
                                                                <th>AS PER UI</th>
                                                                <th>Serial Number of UI<small style="color:red">(ENTER FROM ZERO(0))</small></th>
                                                                <th>AS PER UI VALUES</th>
                                                                <th>UI Page No</th>
                                                                <th>UI Description In/Out</th>
                                                                <th>Slider Step Value</th>
                                                                <th>Default Value</th>
                                                                <th>Notification</th>
                                                                <th>Notification Data</th>
                                                                <th>Developer Notes (If Any)</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                        <tbody>
                                                            <!-- Initial row with input fields and select dropdowns -->
                                                            <tr id="row_1">
                                                                <!-- Individual fields with IDs -->
                                                                <td id="sno_1">1</td>
                                                                <td><input type="text" id="startBytePosition_cmd"
                                                                        name="startBytePosition_cmd"></td>
                                                                <td><input type="text" id="endBytePosition_cmd"
                                                                        name="endBytePosition_cmd"></td>


                                                                <td>
                                                                    <select id="fieldDescription_cmd"
                                                                        name="fieldDescription_cmd">
                                                                        <option value="None" selected>None</option>
                                                                        <option value="CommandId">CommandId</option>
                                                                        <option value="Function Code">Function Code</option>
                                                                        <option value="Checksum">Checksum</option>
                                                                        <option value="Terminator">Terminator</option>
                                                                        <option value="ActionId">ActionId</option>
                                                                        <option value="Data">Data</option>
                                                                        <option value="Error Code">Error Code</option>
                                                                        <option value="Error details">Error details</option>
                                                                        <option value="Operation Code">Operation Code</option>
                                                                        <option value="Trigger">Trigger</option>
                                                                        <option value="SUID">SUID</option>
                                                                        <option value="DUID">DUID</option>
                                                                        <option value="UDP CMD">UDP CMD</option>
                                                                        <option value="ACK">ACK</option>
                                                                        <option value="MEDIA">MEDIA</option>
                                                                        <option value="Frame">Frame</option>
                                                                        <option value="FID">FID</option>
                                                                        <option value="User ID">User ID</option>
                                                                        <option value="SDUID Enable">SDUID Enable</option>
                                                                    </select>
                                                                </td>


                                                                <td><input type="text" id="numberOfBytes_cmd"
                                                                        name="numberOfBytes_cmd"></td>

                                                                <td><input type="text" id="bitSize_cmd"
                                                                        name="bitSize_cmd">
                                                                </td>
                                                                <td>
                                                                    <select id="dataType_cmd" name="dataType_cmd">
                                                                        <option value="None" selected>None</option>
                                                                        <option value="ASCII">ASCII</option>
                                                                        <option value="Binary">Binary</option>
                                                                        <option value="SignedInt">Signed Int</option>
                                                                        <option value="Float">Float</option>
                                                                        <option value="UnsignedInt">Unsigned Int
                                                                        </option>
                                                                        <option value="String">String</option>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select id="valueDefinition_cmd"
                                                                        name="valueDefinition_cmd">
                                                                        <option value="None" selected>None</option>
                                                                        <option value="Fixed value">Fixed Value
                                                                        </option>
                                                                        <option value="Range value">Range Value</option>
                                                                        <option value="Mode value">Mode Value</option>
                                                                        <option value="ASCII">ASCII</option>
                                                                    </select>
                                                                </td>



                                                                <td><input type="text" id="displayValueMin_cmd"
                                                                        name="displayValueMin_cmd"></td>
                                                                <td><input type="text" id="displayValueMax_cmd"
                                                                        name="displayValueMax_cmd"></td>
                                                                <td><input type="text" id="valueInHexMin_cmd"
                                                                        name="valueInHexMin_cmd"></td>
                                                                <td><input type="text" id="valueInHexMax_cmd"
                                                                        name="valueInHexMax_cmd"></td>
                                                                <td>
                                                                    <select id="uiType_cmd" name="uiType_cmd">
                                                                        <option value="None" selected>None</option>
                                                                        <option value="Text">Text
                                                                        </option>
                                                                        <option value="Toggle Switch">Toggle Switch
                                                                        </option>
                                                                        <option value="Slider">Slider</option>
                                                                        <option value="Brightness Slider">Brightness
                                                                            Slider
                                                                        </option>
                                                                        <option value="CCT Slider">CCT Slider</option>
                                                                        <option value="Saturation Slider">Saturation
                                                                            Slider
                                                                        </option>
                                                                        <option value="Airflow Slider">Airflow Slider</option>
                                                                        <option value="Hue Slider Custom">Hue Slider Custom</option>
                                                                        <option value="Hue Slider">Hue Slider</option>
                                                                        <option value="Hue Circle">Hue Circle</option>
                                                                        <option value="Push Button">Push Button (Big)
                                                                        </option>
                                                                        <option value="Drop Down">Drop Down</option>
                                                                        <option value="Trigger">Trigger</option>
                                                                        <option value="Display">Display</option>
                                                                        <option value="Button">Button</option>
                                                             <option value="Auto Trigger With Timer">Auto Trigger With Timer</option>
                                                             <option value="Toast Display">Toast Display</option>
                                                                    </select>
                                                                </td>

                                                                <td><input type="text" id="uiId_cmd" name="uiId_cmd">
                                                                </td>

                                            <td><input type="text" id="asperui_cmd"      name="asperui_cmd"     ></td>
                                            <td><input type="text" id="sno_asperui_cmd"  name="sno_asperui_cmd" ></td>
                                            <td><input type="text" id="asperuivalue_cmd" name="asperuivalue_cmd"></td>


                                                                <td>
                                                                    <select id="uiPageNo_cmd" name="uiPageNo_cmd">
                                                                        <option value="">None</option>
                                                                        <option value="1">1</option>
                                                                        <option value="2">2</option>
                                                                        <option value="3">3</option>
                                                                        <option value="4">4</option>
                                                                        <option value="5">5</option>
                                                                        <option value="6">6</option>
                                                                        <option value="7">7</option>
                                                                        <option value="8">8</option>
                                                                        <option value="9">9</option>
                                                                        <option value="10">10</option>
                                                                    </select>
                                                                </td>





                                                                <td>
                                                                    <select id="uiDescriptionInOut_cmd"
                                                                        name="uiDescriptionInOut_cmd">
                                                                        <option value="None" selected>None</option>
                                                                        <option value="Read/Write">Read/Write</option>
                                                                        <option value="Read">Read</option>
                                                                        <option value="Write">Write</option>
                                                                    </select>
                                                                </td>


                                   <td><input type="text" id="sliderStepValue_cmd" name="sliderStepValue_cmd"></td>
                                                                        
                                   <td><input type="text" id="defaultvalue_cmd" name="defaultvalue_cmd"></td>
                                 
                                   <td>
                                                                    <select id="notification_cmd"
                                                                        name="notification_cmd">
                                                                        <option value="Disable" selected>Disable</option>
                                                                        <option value="Enable">Enable</option> 
                                                                    </select>
                                                                </td>
                                   <td><input type="text" id="notification_data_cmd" name="notification_data_cmd"></td>
                                                                        
                                    <td><input type="text" id="developerNotes_cmd" name="developerNotes_cmd"></td>
                                    </tr>
                                                        </tbody>
                                                    </table>
                                                     <tr>
                                                           <button type="button" onclick="addRow()">+</button>
                                                           </tr>
                                                </div>
                                            </div>
                                        </div>



                                        <!--?php echo form_open(get_uri("items/saveapi"), array("id" => "file-form", "class" => "general-form", "role" => "form")); ?-->
                                        <div id="items-dropzone" class="post-dropzone">

                                            <div class="modal-body clearfix">
                                                <div class="container-fluid">
                                                    <input type="hidden" name="id" value="<?php echo $id; ?>" />

                                                    <h4 style="text-align: center;font-size: 30px; color: green;">
                                                        Response
                                                        FRAME
                                                    </h4>


                                                    <h2 style="font-size: 25px;">Response Frame Information</h2>



                                                    <br><br>
                                                    <div class="commandname">



                                                        <div class="form-group">
                                                            <label class=" col-sm-2" for="resp_parametername">Parameter Name</label>
                                                            <small>Ex : speed,power.....</small>
                                                            <div class="col-sm-4">
                                                                <p class="error product-error"></p>
                                                                <input type="text" class="form-control"
                                                                    id="resp_parametername" name="resp_parametername">
                                                            </div>
                                                        </div>



                                                        <div class="form-group">
                                                            <label class="col-sm-2" for="pwd">Response Data Flow
                                                                Direction</label>
                                                            <div class="col-sm-4">
                                                                <select class="form-control"
                                                                    id="resp_data_flow_direction"
                                                                    name="resp_data_flow_direction">
                                                                    <option value="App/Server to Device">App/Server to
                                                                        Device
                                                                    </option>
                                                                    <option value="Device to App/Server">Device to
                                                                        App/Server
                                                                    </option>
                                                                </select>
                                                            </div>
                                                        </div>




                                                        <div class="form-group">
                                                            <label class="col-sm-2" for="pwd">Frame Type</label>
                                                            <div class="col-sm-4">
                                                                <select class="form-control" id="resp_frametype"
                                                                    name="resp_frametype">
                                                                    <option value="COMMAND">COMMAND</option>
                                                                    <option value="RESPONSE" selected>RESPONSE</option>
                                                                    <option value="ERROR">ERROR</option>
                                                                </select>
                                                            </div>
                                                        </div>


                                                        <div class="form-group">
                                                            <label class=" col-sm-2" for="pwd">Response Frame size in
                                                                bytes</label>
                                                            <small>Ex : 1,2,3,4....</small>
                                                            <div class="col-sm-2">
                                                                <input type="text" class="form-control"
                                                                    id="resp_framesizeinbytes"
                                                                    name="resp_framesizeinbytes">
                                                            </div>
                                                        </div>



                                                        <div class="form-group">
                                                            <label class=" col-sm-2" for="pwd">Response No of
                                                                rows</label>
                                                            <small>Ex : 1,2,3,4....</small>
                                                            <div class="col-sm-2">
                                                                <input type="text" class="form-control"
                                                                    id="resp_noofrows" name="resp_noofrows"
                                                                    oninput="respupdateTable()">
                                                            </div>
                                                        </div>




                                                        <div class="form-group">
                                                            <label class="col-sm-2" for="pwd">Frame Trigger</label>
                                                            <div class="col-sm-4">
                                                                <select class="form-control" id="resp_frametrigger"
                                                                    name="resp_frametrigger">
                                                                    <option value="None" selected>None</option>
                                                                    <option value="INCOMING FRAME">INCOMING FRAME
                                                                    </option>
                                                                    <option value="Toggle Switch">Toggle Switch</option>
                                                                    <option value="Slider">Slider</option>
                                                                    <option value="Brightness Slider">Brightness Slider
                                                                    </option>
                                                                    <option value="Airflow Slider">Airflow Slider</option>
                                                                    <option value="CCT Slider">CCT Slider</option>
                                                                    <option value="Saturation Slider">Saturation Slider
                                                                    </option>
                                                                    <option value="Hue Slider">Hue Slider</option>
                                                                    <option value="Hue Slider Custom">Hue Slider Custom</option>
                                                                    <option value="Hue Circle">Hue Circle</option>
                                                                    <option value="Push Button">Push Button (Big)
                                                                    </option>
                                                                    <option value="Drop Down">Drop Down</option>
                                                                    <option value="Trigger">Trigger</option>
                                                                    <option value="Display">Display</option>
                                                                    <option value="Button">Button</option>
                                                <option value="Auto Trigger With Timer">Auto Trigger With Timer</option>
                                                <option value="Toast Display">Toast Display</option>
                                                                </select>
                                                            </div>
                                                        </div>

         

                                                       <div class="form-group">
                                                    <label class="col-sm-2" for="pwd">Multiple UI</label>
                                                    <div class="col-sm-4">
                                                        <select class="form-control" id="resp_multipleui"
                                                            name="resp_multipleui">
                                                            <option value="false">false</option>
                                                            <option value="true">true</option>
                                                            
                                                        </select>
                                                    </div>
                                                </div>




                                        
                                                     <div class="form-group">
                                                    <label class="col-sm-2" for="pwd">Trigger UI</label>
                                                    <div class="col-sm-4">
                                                        <select class="form-control" id="resp_triggerui" name="resp_triggerui">
                                                            <option value="false">false</option>
                                                            <option value="true">true</option>
                                                            
                                                        </select>
                                                    </div>
                                                </div>





                                                        <div class="form-group">
                                                            <label class=" col-sm-2" for="pwd">Voice Command</label>
                                                            <small>Ex : Yes/No</small>
                                                            <div class="col-sm-2">
                                                                <input type="text" class="form-control"
                                                                    id="resp_voicecommand" name="resp_voicecommand">
                                                            </div>
                                                        </div>

                                                        <div class="form-group">
                                                            <label class=" col-sm-2" for="pwd">Voice control Instruction
                                                                text</label>
                                                            <small>Ex : turn on Fan</small>
                                                            <div class="col-sm-2">
                                                                <input type="text" class="form-control"
                                                                    id="resp_voice_control_instruction_text"
                                                                    name="resp_voice_control_instruction_text">
                                                            </div>
                                                        </div>


                                                        <div class="form-group">
                                                            <label class="col-sm-2" for="productdescription">Remarks (if
                                                                any)</label>
                                                            <div class="col-sm-10">
                                                                <textarea class="form-control" id="resp_appnotification"
                                                                    placeholder="Product Description"
                                                                    name="resp_appnotification" rows="4"
                                                                    oninput="checkWordCount(this)"></textarea>
                                                                <small class="text-muted">Max 200 words</small>
                                                            </div>
                                                        </div>

                                                    </div>


                                                    <div class="table-responsive">
                                                        <div style="overflow-x: auto;">

                                                            <table id="responseTable" class="table">
                                                                <thead>
                                                                    <tr>
                                                                        <th>S.No</th>
                                                                        <th>Start Byte position</th>
                                                                        <th>End Byte position</th>
                                                                        <th>Field Description</th>
                                                                        <th>Number of Bytes</th>
                                                                        <th>Bit Size</th>
                                                                        <th>Data Type</th>
                                                                        <th>Value Definition</th>
                                                                        <th>Display Value (Min)</th>
                                                                        <th>Display Value (Max)</th>
                                                                        <th>Value in Hex (Min)</th>
                                                                        <th>Value in Hex (Max)</th>
                                                                        <th>UI Type</th>
                                                                        <th>UI ID</th>    
                                                                        <th>AS PER UI</th>
                                                                        <th>Serial Number of UI<small style="color:red">(ENTER FROM ZERO(0))</small></th>
                                                                        <th>AS PER UI VALUES</th>
                                                                        <th>UI Page No</th>
                                                                        <th>UI Description In/Out</th>
                                                                        <th>Slider Step Value</th>
                                                                        <th>Default Value</th>
                                                                        <th>Notification</th>
                                                                <th>Notification Data</th>
                                                                        <th>Developer Notes (If Any)</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                <tbody>
                                                                    <!-- Initial row with input fields and select dropdowns -->
                                                                    <tr id="row_1">
                                                                        <!-- Individual fields with IDs -->
                                                                        <td id="sno_1">1</td>
                                                                        <td><input type="text"
                                                                                id="startBytePosition_resp"
                                                                                name="startBytePosition_resp">
                                                                        </td>
                                                                        <td><input type="text" id="endBytePosition_resp"
                                                                                name="endBytePosition_resp">
                                                                        </td>


                                                                        <td>
                                                                            <select id="fieldDescription_resp"
                                                                                name="fieldDescription_resp">
                                                                                <option value="None" selected>None
                                                                                </option>
                                                                                <option value="CommandId">CommandId
                                                                                </option>
                                                                                <option value="Function Code">Function
                                                                                    Code
                                                                                </option>
                                                                                <option value="Checksum">Checksum
                                                                                </option>
                                                                                <option value="Terminator">Terminator
                                                                                </option>
                                                                                <option value="ActionId">ActionId
                                                                                </option>
                                                                                <option value="Data">Data</option>
                                                                                <option value="Error Code">Error Code
                                                                                </option>
                                                                                <option value="Error details">Error details</option>
                                                                                <option value="Operation Code">Operation
                                                                                    Code
                                                                                </option>
                                                                                <option value="Trigger">Trigger</option>
                                                                                <option value="SUID">SUID</option>
                                                                        <option value="DUID">DUID</option>
                                                                        <option value="UDP CMD">UDP CMD</option>
                                                                        <option value="ACK">ACK</option>
                                                                        <option value="MEDIA">MEDIA</option>
                                                                        <option value="Frame">Frame</option>
                                                                        <option value="FID">FID</option>
                                                                        <option value="User ID">User ID</option>
                                                                        <option value="SDUID Enable">SDUID Enable</option>
                                                                            </select>
                                                                        </td>
                                                                        <td><input type="text" id="numberOfBytes_resp"
                                                                                name="numberOfBytes_resp"></td>
                                                                        <td><input type="text" id="bitSize_resp"
                                                                                name="bitSize_resp"></td>
                                                                        <td>
                                                                            <select id="dataType_resp"
                                                                                name="dataType_resp">
                                                                                <option value="None" selected>None
                                                                                </option>
                                                                                <option value="ASCII">ASCII</option>
                                                                                <option value="Binary">Binary</option>
                                                                                <option value="SignedInt">Signed Int
                                                                                </option>
                                                                                <option value="Float">Float</option>
                                                                                <option value="UnsignedInt">Unsigned Int
                                                                                </option>
                                                                                <option value="String">String</option>
                                                                            </select>
                                                                        </td>

                                                                        <td>
                                                                            <select id="valueDefinition_resp"
                                                                                name="valueDefinition_resp">
                                                                                <option value="None" selected>None
                                                                                </option>
                                                                                <option value="Fixed value">Fixed Value
                                                                                </option>
                                                                                <option value="Range value">Range Value
                                                                                </option>
                                                                                <option value="Mode value">Mode Value
                                                                                </option>
                                                                                <option value="ASCII">ASCII</option>
                                                                            </select>
                                                                        </td>

                                                                        <td><input type="text" id="displayValueMin_resp"
                                                                                name="displayValueMin_resp">
                                                                        </td>
                                                                        <td><input type="text" id="displayValueMax_resp"
                                                                                name="displayValueMax_resp">
                                                                        </td>
                                                                        <td><input type="text" id="valueInHexMin_resp"
                                                                                name="valueInHexMin_resp"></td>
                                                                        <td><input type="text" id="valueInHexMax_resp"
                                                                                name="valueInHexMax_resp"></td>
                                                                        <td>
                                                                            <select id="uiType_resp" name="uiType_resp">
                                                                                <option value="None" selected>None
                                                                                </option>
                                                                                <option value="Text">
                                                                                    Text</option>
                                                                                <option value="Toggle Switch">Toggle
                                                                                    Switch</option>
                                                                                <option value="Slider">Slider</option>
                                                                                <option value="Brightness Slider">
                                                                                    Brightness
                                                                                    Slider</option>
                                                                           <option value="Airflow Slider">Airflow Slider</option>
                                                                                <option value="CCT Slider">CCT Slider
                                                                                </option>
                                                                                <option value="Saturation Slider">
                                                                                    Saturation
                                                                                    Slider</option>
                                                                                <option value="Hue Slider">Hue Slider
                                                                                </option>
                                                                         <option value="Hue Slider Custom">Hue Slider Custom</option>
                                                                                <option value="Hue Circle">Hue Circle
                                                                                </option>
                                                                                <option value="Push Button">Push Button
                                                                                    (Big)
                                                                                </option>
                                                                                <option value="Drop Down">Drop Down
                                                                                </option>
                                                                                <option value="Trigger">Trigger</option>
                                                                                <option value="Display">Display</option>
                                                                                <option value="Button">Button</option>
                                                                                <option value="Auto Trigger With Timer">Auto Trigger With Timer</option>
                                                                                <option value="Toast Display">Toast Display</option>

                                                                            </select>
                                                                        </td>


                                             <td><input type="text" id="uiId_resp"  name="uiId_resp">  </td>
                                            <td><input type="text" id="asperui_resp" name="asperui_resp"></td>
                                        <td><input type="text" id="sno_asperui_resp" name="sno_asperui_resp"></td>
                                        <td><input type="text" id="asperuivalue_resp" name="asperuivalue_resp"></td>



                                                                        <td>
                                                                            <select id="uiPageNo_resp"
                                                                                name="uiPageNo_resp">
                                                                                <option value="">None</option>
                                                                                <option value="1">1</option>
                                                                                <option value="2">2</option>
                                                                                <option value="3">3</option>
                                                                                <option value="4">4</option>
                                                                                <option value="5">5</option>
                                                                                <option value="6">6</option>
                                                                                <option value="7">7</option>
                                                                                <option value="8">8</option>
                                                                                <option value="9">9</option>
                                                                                <option value="10">10</option>
                                                                            </select>
                                                                        </td>





                                                                        <td>
                                                                            <select id="uiDescriptionInOut_resp"
                                                                                name="uiDescriptionInOut_resp">
                                                                                <option value="">None</option>
                                                                                <option value="Read/Write">Read/Write
                                                                                </option>
                                                                                <option value="Read">Read</option>
                                                                                <option value="Write">Write</option>
                                                                            </select>
                                                                        </td>


                                                                        <td><input type="text" id="sliderStepValue_resp"
                                                                                name="sliderStepValue_resp">
                                                                        </td>
                                             <td><input type="text" id="defaultvalue_resp" name="defaultvalue_resp"></td>

                                             <td>
                                                                    <select id="notification_resp"
                                                                        name="notification_resp">
                                                                        <option value="Disable" selected>Disable</option>
                                                                        <option value="Enable">Enable</option> 
                                                                    </select>
                                                                </td>

                                   <td><input type="text" id="notification_data_resp" name="notification_data_resp"></td>
                                                                        
                                                                        <td><input type="text" id="developerNotes_resp"
                                                                                name="developerNotes_resp"></td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
 <tr>
                                                           <button type="button" onclick="respaddRow()">+</button>
                                                           </tr>
                                                        </div>
                                                    </div>
                                                </div>





                                                <!--?php echo form_open(get_uri("items/saveapi"), array("id" => "file-form", "class" => "general-form", "role" => "form")); ?-->
                                                <div id="items-dropzone" class="post-dropzone">

                                                    <div class="modal-body clearfix">
                                                        <div class="container-fluid">
                                                            <input type="hidden" name="id" value="<?php echo $id; ?>" />

                                                            <h4
                                                                style="text-align: center;font-size: 30px; color: green;">
                                                                ERROR
                                                                FRAME</h4>


                                                            <h2 style="font-size: 25px;">Error Frame Information</h2>



                                                            <br><br>
                                                            <div class="commandname">



                                                                <div class="form-group">
                                                                    <label class=" col-sm-2" for="error_parametername">Parameter
                                                                        Name</label>
                                                                    <small>Ex : Speed,Power..</small>
                                                                    <div class="col-sm-4">
                                                                        <p class="error product-error"></p>
                                                                        <input type="text" class="form-control"
                                                                            id="error_parametername"
                                                                            name="error_parametername">
                                                                    </div>
                                                                </div>


                                                                <div class="form-group">
                                                                    <label class="col-sm-2" for="pwd">Error Data Flow
                                                                        Direction</label>
                                                                    <div class="col-sm-4">
                                                                        <select class="form-control"
                                                                            id="error_data_flow_direction"
                                                                            name="error_data_flow_direction">
                                                                            <option value="App/Server to Device">
                                                                                App/Server
                                                                                to
                                                                                Device</option>
                                                                            <option value="Device to App/Server">Device
                                                                                to
                                                                                App/Server</option>
                                                                        </select>
                                                                    </div>
                                                                </div>




                                                                <div class="form-group">
                                                                    <label class="col-sm-2" for="pwd">Frame Type</label>
                                                                    <div class="col-sm-4">
                                                                        <select class="form-control"
                                                                            id="error_frametype" name="error_frametype">
                                                                            <option value="COMMAND">COMMAND</option>
                                                                            <option value="RESPONSE">RESPONSE</option>
                                                                            <option value="ERROR" selected>ERROR
                                                                            </option>
                                                                        </select>
                                                                    </div>
                                                                </div>


                                                                <div class="form-group">
                                                                    <label class=" col-sm-2" for="pwd">Error Frame size
                                                                        in
                                                                        bytes</label>
                                                                    <small>Ex : 1,2,3,4....</small>
                                                                    <div class="col-sm-2">
                                                                        <input type="text" class="form-control"
                                                                            id="error_framesizeinbytes"
                                                                            name="error_framesizeinbytes">
                                                                    </div>
                                                                </div>



                                                                <div class="form-group">
                                                                    <label class=" col-sm-2" for="pwd">Error No of
                                                                        rows</label>
                                                                    <small>Ex : 1,2,3,4....</small>
                                                                    <div class="col-sm-2">
                                                                        <input type="text" class="form-control"
                                                                            id="error_noofrows" name="error_noofrows"
                                                                            oninput="errorupdateTable()">
                                                                    </div>
                                                                </div>






                                                                <div class="form-group">
                                                                    <label class="col-sm-2" for="pwd">Frame
                                                                        Trigger</label>
                                                                    <div class="col-sm-4">
                                                                        <select class="form-control"
                                                                            id="error_frametrigger"
                                                                            name="error_frametrigger">
                                                                            <option value="None" selected>None</option>
                                                                            <option value="INCOMING FRAME">INCOMING
                                                                                FRAME
                                                                            </option>
                                                                            <option value="Toggle Switch">Toggle Switch
                                                                            </option>
                                                                            <option value="Slider">Slider</option>
                                                                            <option value="Brightness Slider">Brightness
                                                                                Slider
                                                                            </option>
                                                                            <option value="Airflow Slider">Airflow Slider</option>
                                                                            <option value="CCT Slider">CCT Slider
                                                                            </option>
                                                                            <option value="Saturation Slider">Saturation
                                                                                Slider
                                                                            </option>
                                                                            <option value="Hue Slider">Hue Slider
                                                                            </option>
                                                                            <option value="Hue Slider Custom">Hue Slider Custom</option>
                                                                            <option value="Hue Circle">Hue Circle
                                                                            </option>
                                                                            <option value="Push Button">Push Button
                                                                                (Big)
                                                                            </option>
                                                                            <option value="Drop Down">Drop Down</option>
                                                                            <option value="Trigger">Trigger</option>
                                                                            <option value="Display">Display</option>
                                                                            <option value="Button">Button</option>
                                                         <option value="Auto Trigger With Timer">Auto Trigger With Timer</option>
                                                         <option value="Toast Display">Toast Display</option>

                                                                        </select>
                                                                    </div>
                                                                </div>


                                                                <div class="form-group">
                                                    <label class="col-sm-2" for="pwd">Multiple UI</label>
                                                    <div class="col-sm-4">
                                                        <select class="form-control" id="error_multipleui"
                                                            name="error_multipleui">
                                                            <option value="false">false</option>
                                                            <option value="true">true</option>
                                                            
                                                        </select>
                                                    </div>
                                                </div>






                                                        <div class="form-group">
                                                    <label class="col-sm-2" for="pwd">Trigger UI</label>
                                                    <div class="col-sm-4">
                                                        <select class="form-control" id="error_triggerui" name="error_triggerui">
                                                            <option value="false">false</option>
                                                            <option value="true">true</option>
                                                            
                                                        </select>
                                                    </div>
                                                </div>





                                                                <div class="form-group">
                                                                    <label class=" col-sm-2" for="pwd">Voice
                                                                        Command</label>
                                                                    <small>Ex : Yes/No</small>
                                                                    <div class="col-sm-2">
                                                                        <input type="text" class="form-control"
                                                                            id="error_voicecommand"
                                                                            name="error_voicecommand">
                                                                    </div>
                                                                </div>

                                                                <div class="form-group">
                                                                    <label class=" col-sm-2" for="pwd">Voice control
                                                                        Instruction
                                                                        text</label>
                                                                    <small>Ex : Turn on Fan</small>
                                                                    <div class="col-sm-2">
                                                                        <input type="text" class="form-control"
                                                                            id="error_voice_control_instruction_text"
                                                                            name="error_voice_control_instruction_text">
                                                                    </div>
                                                                </div>


                                                                <div class="form-group">
                                                                    <label class="col-sm-2"
                                                                        for="productdescription">Remarks
                                                                        (if
                                                                        any)</label>
                                                                    <div class="col-sm-10">
                                                                        <textarea class="form-control"
                                                                            id="error_appnotification"
                                                                            name="error_appnotification"
                                                                            rows="4"></textarea>
                                                                        <small class="text-muted">Max 200 words</small>
                                                                    </div>
                                                                </div>

                                                            </div>


                                                            <div class="table-responsive">
                                                                <div style="overflow-x: auto;">


                                                                    <table id="errorTable" class="table">
                                                                        <thead>
                                                                            <tr>
                                                                                <th>S.No</th>
                                                                                <th>Start Byte position</th>
                                                                                <th>End Byte position</th>
                                                                                <th>Field Description</th>
                                                                                <th>Number of Bytes</th>
                                                                                <th>Bit Size</th>
                                                                                <th>Data Type</th>
                                                                                <th>Value Definition</th>
                                                                                <th>Display Value (Min)</th>
                                                                                <th>Display Value (Max)</th>
                                                                                <th>Value in Hex (Min)</th>
                                                                                <th>Value in Hex (Max)</th>
                                                                                <th>UI Type</th>
                                                                                <th>UI ID</th>          
                                                                                <th>AS PER UI</th>
                                                                                <th>Serial Number of UI<small style="color:red">(ENTER FROM ZERO(0))</small></th>
                                                                                <th>AS PER UI VALUES</th>
                                                                                <th>UI Page No</th>
                                                                                <th>UI Description In/Out</th>
                                                                                <th>Slider Step Value</th>
                                                                                <th>Default Value</th>
                                                                                <th>Notification</th>
                                                                <th>Notification Data</th>
                                                                                <th>Developer Notes (If Any)</th>
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                        <tbody>
                                                                            <!-- Initial row with input fields and select dropdowns -->
                                                                            <tr id="row_1">
                                                                                <!-- Individual fields with IDs -->
                                                                                <td id="sno_1">1</td>
                                                                                <td><input type="text"
                                                                                        id="startBytePosition_error"
                                                                                        name="startBytePosition_error">
                                                                                </td>
                                                                                <td><input type="text"
                                                                                        id="endBytePosition_error"
                                                                                        name="endBytePosition_error">
                                                                                </td>


                                                                                <td>
                                                                                    <select id="fieldDescription_error"
                                                                                        name="fieldDescription_error">
                                                                                        <option value="None" selected>
                                                                                            None
                                                                                        </option>
                                                                                        <option value="CommandId">
                                                                                            CommandId</option>
                                                                                        <option value="Function Code">
                                                                                            Function
                                                                                            Code</option>
                                                                                        <option value="Checksum">
                                                                                            Checksum
                                                                                        </option>
                                                                                        <option value="Terminator">
                                                                                            Terminator
                                                                                        </option>
                                                                                        <option value="ActionId">
                                                                                            ActionId
                                                                                        </option>
                                                                                        <option value="Data">Data
                                                                                        </option>
                                                                                        <option value="Error Code">Error
                                                                                            Code
                                                                                        </option>
                                                                                        <option value="Error details">Error details</option>
                                                                                        <option value="Operation Code">
                                                                                            Operation
                                                                                            Code</option>
                                                                                         <option value="Trigger">Trigger</option>
                                                                                         <option value="SUID">SUID</option>
                                                                        <option value="DUID">DUID</option>
                                                                        <option value="UDP CMD">UDP CMD</option>
                                                                        <option value="ACK">ACK</option>
                                                                        <option value="MEDIA">MEDIA</option>
                                                                        <option value="Frame">Frame</option>
                                                                        <option value="FID">FID</option>
                                                                        <option value="User ID">User ID</option>
                                                                        <option value="SDUID Enable">SDUID Enable</option>
                                                                                    </select>
                                                                                </td>
                                                                                <td><input type="text"
                                                                                        id="numberOfBytes_error"
                                                                                        name="numberOfBytes_error"></td>
                                                                                <td><input type="text"
                                                                                        id="bitSize_error"
                                                                                        name="bitSize_error">
                                                                                </td>
                                                                                <td>
                                                                                    <select id="dataType_error"
                                                                                        name="dataType_error">
                                                                                        <option value="None" selected>
                                                                                            None
                                                                                        </option>
                                                                                        <option value="ASCII">ASCII
                                                                                        </option>
                                                                                        <option value="Binary">Binary
                                                                                        </option>
                                                                                        <option value="SignedInt">Signed
                                                                                            Int
                                                                                        </option>
                                                                                        <option value="Float">Float
                                                                                        </option>
                                                                                        <option value="UnsignedInt">
                                                                                            Unsigned
                                                                                            Int
                                                                                        </option>
                                                                                        <option value="String">String</option>
                                                                                    </select>
                                                                                </td>

                                                                                <td>
                                                                                    <select id="valueDefinition_error"
                                                                                        name="valueDefinition_error">
                                                                                        <option value="None" selected>
                                                                                            None
                                                                                        </option>
                                                                                        <option value="Fixed Value">
                                                                                            Fixed value</option>
                                                                                        <option value="Range Value">
                                                                                            Range
                                                                                            value
                                                                                        </option>
                                                                                        <option value="Mode Value">Mode
                                                                                            value
                                                                                        </option>
                                                                                        <option value="ASCII">ASCII
                                                                                        </option>
                                                                                    </select>
                                                                                </td>

                                                                                <td><input type="text"
                                                                                        id="displayValueMin_error"
                                                                                        name="displayValueMin_error">
                                                                                </td>
                                                                                <td><input type="text"
                                                                                        id="displayValueMax_error"
                                                                                        name="displayValueMax_error">
                                                                                </td>
                                                                                <td><input type="text"
                                                                                        id="valueInHexMin_error"
                                                                                        name="valueInHexMin_error"></td>
                                                                                <td><input type="text"
                                                                                        id="valueInHexMax_error"
                                                                                        name="valueInHexMax_error"></td>
                                                                                <td>
                                                                                    <select id="uiType_error"
                                                                                        name="uiType_error">
                                                                                        <option value="None" selected>
                                                                                            None
                                                                                        </option>
                                                                                        <option value="Text">
                                                                                            Text</option>
                                                                                        <option value="Toggle Switch">
                                                                                            Toggle Switch</option>
                                                                                        <option value="Slider">Slider
                                                                                        </option>
                                                                                        <option
                                                                                            value="Brightness Slider">
                                                                                            Brightness Slider</option>
                                                                          <option value="Airflow Slider">Airflow Slider</option>
                                                                                        <option value="CCT Slider">CCT
                                                                                            Slider
                                                                                        </option>
                                                                                        <option
                                                                                            value="Saturation Slider">
                                                                                            Saturation Slider</option>
                                                                                        <option value="Hue Slider">Hue
                                                                                            Slider
                                                                                        </option>
                                                                         <option value="Hue Slider Custom">Hue Slider Custom</option>
                                                                                        <option value="Hue Circle">Hue
                                                                                            Circle
                                                                                        </option>
                                                                                        <option value="Push Button">Push
                                                                                            Button
                                                                                            (Big)</option>
                                                                                        <option value="Drop Down">Drop
                                                                                            Down
                                                                                        </option>
                                                                                        <option value="Trigger">Trigger
                                                                                        </option>
                                                                                        <option value="Display">Display
                                                                                        </option>
                                                                                        <option value="Button">Button
                                                                                        </option>
                                                                                        <option value="Toast Display">Toast Display</option>

                                                                                    </select>
                                                                                </td>



              <td><input type="text" id="uiId_error"  name="uiId_error"></td>

                <td><input type="text"  id="asperui_error"  name="asperui_error"> </td>
                <td><input type="text"  id="sno_asperui_error"  name="sno_asperui_error"> </td>
                <td><input type="text" id="asperuivalue_error"  name="asperuivalue_error">  </td>

                                                                                <td>
                                                                                    <select id="uiPageNo_error"
                                                                                        name="uiPageNo_error">
                                                                                        <option value="">None</option>
                                                                                        <option value="1">1</option>
                                                                                        <option value="2">2</option>
                                                                                        <option value="3">3</option>
                                                                                        <option value="4">4</option>
                                                                                        <option value="5">5</option>
                                                                                        <option value="6">6</option>
                                                                                        <option value="7">7</option>
                                                                                        <option value="8">8</option>
                                                                                        <option value="9">9</option>
                                                                                        <option value="10">10</option>
                                                                                    </select>
                                                                                </td>




                                                                                <td>
                                                                                    <select
                                                                                        id="uiDescriptionInOut_error"
                                                                                        name="uiDescriptionInOut_error">
                                                                                        <option value="None" selected>
                                                                                            None
                                                                                        </option>
                                                                                        <option value="Read/Write">
                                                                                            Read/Write</option>
                                                                                        <option value="Read">Read
                                                                                        </option>
                                                                                        <option value="Write">Write</option>
                                                                                    </select>
                                                                                </td>


                                                                                <td><input type="text"
                                                                                        id="sliderStepValue_error"
                                                                                        name="sliderStepValue_error">
                                                                                </td>
                                                                                
                          <td><input type="text" id="defaultvalue_error" name="defaultvalue_error"></td>   

                           <td>
                                                                    <select id="notification_error"
                                                                        name="notification_error">
                                                                        <option value="Disable" selected>Disable</option>
                                                                        <option value="Enable">Enable</option> 
                                                                    </select>
                                                                </td>

                          <td><input type="text" id="notification_data_error" name="notification_data_error"></td>
                          
                          
                                                                                
                                                                                <td><input type="text"
                                                                                        id="developerNotes_error"
                                                                                        name="developerNotes_error">
                                                                                </td>
                                                                            </tr>
                                                                        </tbody>
                                                                    </table>
 <tr>
                                                           <button type="button" onclick="erroraddRow()">+</button>
                                                           </tr>

                                                                </div>
                                                            </div>
                                                        </div>





 
                                                        <input style="margin-top: 20px; color: white; border: none; background-color: green;" type="submit" value="upload" name="submit">
                                                    </div>
                                                     
                    </form>



                    <!--div class="modal-footer">   
            <button type="button" class="btn btn-primary" id="save-btn"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div-->
        <script>
        function validatePageName() {
            var input = document.getElementById("pagenames").value;
            if (input === "Page0") {
                alert("Page0 as Page name is invalid");
            }
        }
    </script>

                    <script type="text/javascript">
 
    
 

                        /***************additional_table******************************************/


  document.getElementById('file-form').onsubmit = function() {
        var modelName = document.getElementById('modelname').value;
        if (modelName.trim() === '') {
            alert('Please enter the Model Name.');
            return false; 
        }
        return true; 
    };
    
    function changeImage(input) {
        var file = input.files[0];
        var reader = new FileReader();
        
        reader.onload = function(e) {
            var img = document.getElementById('imageUpload-preview');
            img.src = e.target.result;
            img.style.display = 'block';
        };
        
        if (file) {
            reader.readAsDataURL(file);
        }
    }













 
function removeRow(button) {
    var row = button.parentNode.parentNode;
    row.parentNode.removeChild(row);
}

                        function addRow() {
    var table = document.getElementById("additionalTable");
    var index = table.rows.length; 
                            var newRow = table.insertRow(-1);  
                            var cells = [
                                '<td>' + index + '</td>', // S.No
                                '<td><input type="text" name="startBytePosition_cmd_' + index + '"></td>',
                                '<td><input type="text" name="endBytePosition_cmd_' + index + '"></td>',
                                '<td><select name="fieldDescription_cmd_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="CommandId">CommandId</option>' +
                                '<option value="Function Code">Function Code</option>' +
                                '<option value="Checksum">Checksum</option>' +
                                '<option value="Terminator">Terminator</option>' +
                                '<option value="ActionId">ActionId</option>' +
                                '<option value="Data">Data</option>' +
                                '<option value="Error Code">Error Code</option>' +
                                '<option value="Error details">Error details</option>'+
                                '<option value="Operation Code">Operation Code</option>' +
                                '<option value="Trigger">Trigger</option>' +
                                '<option value="SUID">SUID</option>'+
                                                                        '<option value="DUID">DUID</option>'+
                                                                       '<option value="UDP CMD">UDP CMD</option>'+
                                                                        '<option value="ACK">ACK</option>'+
                                                                        '<option value="MEDIA">MEDIA</option>'+
                                                                        '<option value="Frame">Frame</option>'+
                                                                        '<option value="FID">FID</option>'+
                                                                        '<option value="User ID">User ID</option>'+
                                                                        '<option value="SDUID Enable">SDUID Enable</option>'+
                                '</select></td>',
                                '<td><input type="text" name="numberOfBytes_cmd_' + index + '"></td>',
                                '<td><input type="text" name="bitSize_cmd_' + index + '"></td>',

                                '<td><select name="dataType_cmd_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="ASCII">ASCII</option>' +
                                '<option value="Binary">Binary</option>' +
                                '<option value="SignedInt">Signed Int</option>' +
                                '<option value="Float">Float</option>' +
                                '<option value="UnsignedInt">Unsigned Int</option>' +
                                '<option value="String">String</option>'+
                                '</select></td>',


                                '<td><select name="valueDefinition_cmd_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="Fixed Value">Fixed Value</option>' +
                                '<option value="Range Value">Range Value</option>' +
                                '<option value="Mode Value">Mode Value</option>' +
                                '<option value="ASCII">ASCII</option>' +
                                '</select></td>',


                                '<td><input type="text" name="displayValueMin_cmd_' + index + '"></td>',
                                '<td><input type="text" name="displayValueMax_cmd_' + index + '"></td>',
                                '<td><input type="text" name="valueInHexMin_cmd_' + index + '"></td>',
                                '<td><input type="text" name="valueInHexMax_cmd_' + index + '"></td>',
                                '<td><select name="uiType_cmd_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="Text">Text</option>' +
                                '<option value="Toggle Switch">Toggle Switch</option>' +
                                '<option value="Slider">Slider</option>' +
                                '<option value="Brightness Slider">Brightness Slider</option>' +
                                '<option value="Airflow Slider">Airflow Slider</option>' +
                                '<option value="CCT Slider">CCT Slider</option>' +
                                '<option value="Saturation Slider">Saturation Slider</option>' +
                                '<option value="Hue Slider">Hue Slider</option>' +
                                '<option value="Hue Slider Custom">Hue Slider Custom</option>' +
                                '<option value="Hue Circle">Hue Circle</option>' +
                                '<option value="Push Button">Push Button (Big)</option>' +
                                '<option value="Drop Down">Drop Down</option>' +
                                '<option value="Trigger">Trigger</option>' +
                                '<option value="Display">Display</option>' +
                                '<option value="Button">Button (Big)</option>' +
                                '<option value="Toast Display">Toast Display</option>'+


                                '</select></td>',
                                '<td><input type="text" name="uiId_cmd_' + index + '"></td>',
                                '<td><input type="text" name="asperui_cmd_' + index + '"></td>',
                                '<td><input type="text" name="sno_asperui_cmd' + index + '"></td>',
                                '<td><input type="text" name="asperuivalue_cmd_' + index + '"></td>',




                                '<td><select name="uiPageNo_cmd_' + index + '">' +
                                '<option value="None">None</option>' + 
                                '<option value="1">1</option>' +
                                '<option value="2">2</option>' +
                                '<option value="3">3</option>' +
                                '<option value="4">4</option>' +
                                '<option value="5">5</option>' +
                                '<option value="6">6</option>' +
                                '<option value="7">7</option>' +
                                '<option value="8">8</option>' +
                                '<option value="9">9</option>' +
                                '<option value="10">10</option>' +
                                '</select></td>',




                                '<td><select name="uiDescriptionInOut_cmd_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="Read/Write">Read/Write</option>' +
                                '<option value="Read">Read</option>' +
                                '<option value="Write">Write</option>' +
                                '</select></td>',


                                '<td><input type="text" name="sliderStepValue_cmd_' + index + '"></td>',
                                '<td><input type="text" name="defaultvalue_cmd_' + index + '"></td>', 

                                '<td><select name="notification_cmd_' + index + '">' +
                                '<option value="Disable">Disable</option>' +
                                '<option value="Enable">Enable</option>' + 
                                '</select></td>',

                                '<td><input type="text" name="notification_data_cmd_' + index + '"></td>',
                                '<td><input type="text" name="developerNotes_cmd_' + index + '"></td>'
                            ];
                              

                            // Insert cells into the new row
                            for (var i = 0; i < cells.length; i++) {
                                var cell = newRow.insertCell(i);
                                cell.innerHTML = cells[i];
                            }

                            // Add a remove button to delete the row if needed
                            var removeCell = newRow.insertCell(-1);
                            removeCell.innerHTML = '<button onclick="removeRow(this)">Remove</button>';
                        }




                        var debounceTimer;

                        function updateTable() {
                            clearTimeout(debounceTimer);

                            debounceTimer = setTimeout(function () {
                                var frameSizeInput = document.getElementById('cmd_noofrows');
                                var frameSize = parseInt(frameSizeInput.value) || 0; // Get the value or default to 0 if empty or NaN
                                var table = document.getElementById('additionalTable');

                                // Clear previous rows
                                while (table.rows.length > 1) {
                                    table.deleteRow(1);
                                }

                                // Add new rows
                                for (var i = 0; i < Math.max(1, frameSize); i++) {
                                    addRow(i + 1);
                                }
                            }, 500);
                        }

 
















                        /******************************************************************/

                        /*********response table*******************************************/
 function respaddRow() {
    var table = document.getElementById("responseTable");
    var index = table.rows.length;  
                            var newRow = table.insertRow(-1); // Insert at the end of the table
                            var cells = [
                                '<td>' + index + '</td>', // S.No
                                '<td><input type="text" name="startBytePosition_resp_' + index + '"></td>',
                                '<td><input type="text" name="endBytePosition_resp_' + index + '"></td>',
                                '<td><select name="fieldDescription_resp_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="CommandId">CommandId</option>' +
                                '<option value="Function Code">Function Code</option>' +
                                '<option value="Checksum">Checksum</option>' +
                                '<option value="Terminator">Terminator</option>' +
                                '<option value="ActionId">ActionId</option>' +
                                '<option value="Data">Data</option>' +
                                '<option value="Error Code">Error Code</option>' +
                                '<option value="Error details">Error details</option>'+
                                '<option value="Operation Code">Operation Code</option>' +
                                '<option value="Trigger">Trigger</option>' +
                                '<option value="SUID">SUID</option>'+
                                                                        '<option value="DUID">DUID</option>'+
                                                                       '<option value="UDP CMD">UDP CMD</option>'+
                                                                        '<option value="ACK">ACK</option>'+
                                                                        '<option value="MEDIA">MEDIA</option>'+
                                                                        '<option value="Frame">Frame</option>'+
                                                                        '<option value="FID">FID</option>'+
                                                                        '<option value="User ID">User ID</option>'+
                                                                        '<option value="SDUID Enable">SDUID Enable</option>'+
                                '</select></td>',
                                '<td><input type="text" name="numberOfBytes_resp_' + index + '"></td>',
                                '<td><input type="text" name="bitSize_resp_' + index + '"></td>',
                                '<td><select name="dataType_resp_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="ASCII">ASCII</option>' +
                                '<option value="Binary">Binary</option>' +
                                '<option value="SignedInt">Signed Int</option>' +
                                '<option value="Float">Float</option>' +
                                '<option value="UnsignedInt">Unsigned Int</option>' +
                                '<option value="String">String</option>'+
                                '</select></td>',
                                

                                '<td><select name="valueDefinition_resp_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="Fixed Value">Fixed Value</option>' +
                                '<option value="Range Value">Range Value</option>' +
                                '<option value="Mode Value">Mode Value</option>' +
                                '<option value="ASCII">ASCII</option>' +
                                '</select></td>',


                                '<td><input type="text" name="displayValueMin_resp_' + index + '"></td>',
                                '<td><input type="text" name="displayValueMax_resp_' + index + '"></td>',
                                '<td><input type="text" name="valueInHexMin_resp_' + index + '"></td>',
                                '<td><input type="text" name="valueInHexMax_resp_' + index + '"></td>',
                                '<td><select name="uiType_resp_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="Text">Text</option>' +
                                '<option value="Toggle Switch">Toggle Switch</option>' +
                                '<option value="Slider">Slider</option>' +
                                '<option value="Brightness Slider">Brightness Slider</option>' +
                                '<option value="Airflow Slider">Airflow Slider</option>' +
                                '<option value="CCT Slider">CCT Slider</option>' +
                                '<option value="Saturation Slider">Saturation Slider</option>' +
                                '<option value="Hue Slider">Hue Slider</option>' +
                                '<option value="Hue Slider Custom">Hue Slider Custom</option>' +
                                '<option value="Hue Circle">Hue Circle</option>' +
                                '<option value="Push Button">Push Button (Big)</option>' +
                                '<option value="Drop Down">Drop Down</option>' +
                                '<option value="Trigger">Trigger</option>' +
                                '<option value="Display">Display</option>' +
                                '<option value="Button">Button (Big)</option>' +
                                '<option value="Toast Display">Toast Display</option>'+
                                '</select></td>',


                                '<td><input type="text" name="uiId_resp_' + index + '"></td>',
                                '<td><input type="text" name="asperui_resp_' + index + '"></td>',
                                '<td><input type="text" name="sno_asperui_resp' + index + '"></td>',
                                '<td><input type="text" name="asperuivalue_resp_' + index + '"></td>',




                                '<td><select name="uiPageNo_resp_' + index + '">' +
                                '<option value="None">None</option>' + 
                                '<option value="1">1</option>' +
                                '<option value="2">2</option>' +
                                '<option value="3">3</option>' +
                                '<option value="4">4</option>' +
                                '<option value="5">5</option>' +
                                '<option value="6">6</option>' +
                                '<option value="7">7</option>' +
                                '<option value="8">8</option>' +
                                '<option value="9">9</option>' +
                                '<option value="10">10</option>' +
                                '</select></td>',



                                '<td><select name="uiDescriptionInOut_resp_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="Read/Write">Read/Write</option>' +
                                '<option value="Read">Read</option>' +
                                '<option value="Write">Write</option>' +
                                '</select></td>',


                                '<td><input type="text" name="sliderStepValue_resp_' + index + '"></td>',
                                '<td><input type="text" name="defaultvalue_resp_' + index + '"></td>',
 
                                '<td><select name="notification_resp_' + index + '">' +
                                '<option value="Disable">Disable</option>' +
                                '<option value="Enable">Enable</option>' + 
                                '</select></td>',

                                '<td><input type="text" name="notification_data_resp_' + index + '"></td>',
                                '<td><input type="text" name="developerNotes_resp_' + index + '"></td>'
                            ];
                             

                            // Insert cells into the new row
                            for (var i = 0; i < cells.length; i++) {
                                var cell = newRow.insertCell(i);
                                cell.innerHTML = cells[i];
                            }

                            // Add a remove button to delete the row if needed
                            var removeCell = newRow.insertCell(-1);
                            removeCell.innerHTML = '<button onclick="removeRow(this)">Remove</button>';
                        }



                        /*
                        function respupdateTable() {
                        
                        clearTimeout(debounceTimer);
                        
                            var frameSize = parseInt(document.getElementById('resp_noofrows').value);
                            var table = document.getElementById('responseTable');
                        
                            debounceTimer = setTimeout(function() {
                                   
                            while (table.rows.length > 2) {
                                table.deleteRow(1);
                            }
                                for (var i = 0; i < frameSize; i++) {
                                respaddRow(i + 1);     }
                        
                                }, 500); 
                        }
                        */


                        function respupdateTable() {
                            clearTimeout(debounceTimer);

                            debounceTimer = setTimeout(function () {
                                var frameSizeInput = document.getElementById('resp_noofrows');
                                var frameSize = parseInt(frameSizeInput.value) || 0; // Get the value or default to 0 if empty or NaN
                                var table = document.getElementById('responseTable');

                                // Clear previous rows
                                while (table.rows.length > 1) {
                                    table.deleteRow(1);
                                }

                                // Add new rows
                                for (var i = 0; i < Math.max(1, frameSize); i++) {
                                     respaddRow(i + 1);
                                }
                            }, 500);
                        }






                        /********************************************************************/
                        /**************error table******************************************/
 function erroraddRow() {
    var table = document.getElementById("errorTable");
    var index = table.rows.length;  
                            var newRow = table.insertRow(-1); // Insert at the end of the table
                            var cells = [
                                '<td>' + index + '</td>', // S.No
                                '<td><input type="text" name="startBytePosition_error_' + index + '"></td>',
                                '<td><input type="text" name="endBytePosition_error_' + index + '"></td>',
                                '<td><select name="fieldDescription_error_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="CommandId">CommandId</option>' +
                                '<option value="Function Code">Function Code</option>' +
                                '<option value="Checksum">Checksum</option>' +
                                '<option value="Terminator">Terminator</option>' +
                                '<option value="ActionId">ActionId</option>' +
                                '<option value="Data">Data</option>' +
                                '<option value="Error Code">Error Code</option>' +
                                '<option value="Error details">Error details</option>'+
                                '<option value="Operation Code">Operation Code</option>' +
                                '<option value="Trigger">Trigger</option>' +
                                '<option value="SUID">SUID</option>'+
                                                                        '<option value="DUID">DUID</option>'+
                                                                       '<option value="UDP CMD">UDP CMD</option>'+
                                                                        '<option value="ACK">ACK</option>'+
                                                                        '<option value="MEDIA">MEDIA</option>'+
                                                                        '<option value="Frame">Frame</option>'+
                                                                        '<option value="FID">FID</option>'+
                                                                        '<option value="User ID">User ID</option>'+
                                                                        '<option value="SDUID Enable">SDUID Enable</option>'+
                                '</select></td>',
                                '<td><input type="text" name="numberOfBytes_error_' + index + '"></td>',
                                '<td><input type="text" name="bitSize_error_' + index + '"></td>',
                                '<td><select name="dataType_error_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="ASCII">ASCII</option>' +
                                '<option value="Binary">Binary</option>' +
                                '<option value="SignedInt">Signed Int</option>' +
                                '<option value="Float">Float</option>' +
                                '<option value="UnsignedInt">Unsigned Int</option>' +
                                '<option value="String">String</option>'+
                                '</select></td>',


                                '<td><select name="valueDefinition_error_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="Fixed Value">Fixed Value</option>' +
                                '<option value="Range Value">Range Value</option>' +
                                '<option value="Mode Value">Mode Value</option>' +
                                '<option value="ASCII">ASCII</option>' +
                                '</select></td>',

                                '<td><input type="text" name="displayValueMin_error_' + index + '"></td>',
                                '<td><input type="text" name="displayValueMax_error_' + index + '"></td>',
                                '<td><input type="text" name="valueInHexMin_error_' + index + '"></td>',
                                '<td><input type="text" name="valueInHexMax_error_' + index + '"></td>',
                                '<td><select name="uiType_error_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="Text">Text</option>' +
                                '<option value="Toggle Switch">Toggle Switch</option>' +
                                '<option value="Slider">Slider</option>' +
                                '<option value="Brightness Slider">Brightness Slider</option>' +
                                '<option value="Airflow Slider">Airflow Slider</option>' +
                                '<option value="CCT Slider">CCT Slider</option>' +
                                '<option value="Saturation Slider">Saturation Slider</option>' +
                                '<option value="Hue Slider">Hue Slider</option>' +
                                '<option value="Hue Slider Custom">Hue Slider Custom</option>' +
                                '<option value="Hue Circle">Hue Circle</option>' +
                                '<option value="Push Button">Push Button (Big)</option>' +
                                '<option value="Drop Down">Drop Down</option>' +
                                '<option value="Trigger">Trigger</option>' +
                                '<option value="Display">Display</option>' +
                                '<option value="Button">Button (Big)</option>' +
                                '<option value="Toast Display">Toast Display</option>'+
                                '</select></td>',

                                '<td><input type="text" name="uiId_error_' + index + '"></td>',
                                '<td><input type="text" name="asperui_error_' + index + '"></td>',
                                '<td><input type="text" name="sno_asperui_error' + index + '"></td>',
                                '<td><input type="text" name="asperuivalue_error_' + index + '"></td>',



                                '<td><select name="uiPageNo_error_' + index + '">' +
                                '<option value="None">None</option>' + 
                                '<option value="1">1</option>' +
                                '<option value="2">2</option>' +
                                '<option value="3">3</option>' +
                                '<option value="4">4</option>' +
                                '<option value="5">5</option>' +
                                '<option value="6">6</option>' +
                                '<option value="7">7</option>' +
                                '<option value="8">8</option>' +
                                '<option value="9">9</option>' +
                                '<option value="10">10</option>' +
                                '</select></td>',



                                '<td><select name="uiDescriptionInOut_error_' + index + '">' +
                                '<option value="None">None</option>' +
                                '<option value="Read/Write">Read/Write</option>' +
                                '<option value="Read">Read</option>' +
                                '<option value="Write">Write</option>' +
                                '</select></td>',


                                '<td><input type="text" name="sliderStepValue_error_' + index + '"></td>',
                                '<td><input type="text" name="defaultvalue_error_' + index + '"></td>',
 
                                '<td><select name="notification_error_' + index + '">' +
                                '<option value="Disable">Disable</option>' +
                                '<option value="Enable">Enable</option>' + 
                                '</select></td>',

                                '<td><input type="text" name="notification_data_error_' + index + '"></td>',
                                '<td><input type="text" name="developerNotes_error_' + index + '"></td>'
                            ];
                             

                            // Insert cells into the new row
                            for (var i = 0; i < cells.length; i++) {
                                var cell = newRow.insertCell(i);
                                cell.innerHTML = cells[i];
                            }

                            // Add a remove button to delete the row if needed
                            var removeCell = newRow.insertCell(-1);
                            removeCell.innerHTML = '<button onclick="removeRow(this)">Remove</button>';
                        }





                        /*
                        function errorupdateTable() {
                        
                        clearTimeout(debounceTimer);
                        
                            var frameSize = parseInt(document.getElementById('error_noofrows').value);
                            var table = document.getElementById('errorTable');
                        
                            debounceTimer = setTimeout(function() {
                                   
                            while (table.rows.length > 2) {
                                table.deleteRow(1);
                            }
                                for (var i = 0; i < frameSize; i++) {
                                erroraddRow(i + 1);     }
                        
                                }, 500); 
                        }
                        */



                        function errorupdateTable() {
                            clearTimeout(debounceTimer);

                            debounceTimer = setTimeout(function () {
                                var frameSizeInput = document.getElementById('error_noofrows');
                                var frameSize = parseInt(frameSizeInput.value) || 0; // Get the value or default to 0 if empty or NaN
                                var table = document.getElementById('errorTable');

                                // Clear previous rows
                                while (table.rows.length > 1) {
                                    table.deleteRow(1);
                                }

                                // Add new rows
                                for (var i = 0; i < Math.max(1, frameSize); i++) {
                                     erroraddRow(i + 1);
                                }
                            }, 500);
                        }







                        /*****************************************************************/

                        function showImagePreview(input) {
                            var preview = document.getElementById('brandlogo-preview');
                            var file = input.files[0];
                            var reader = new FileReader();

                            reader.onloadend = function () {
                                preview.src = reader.result;
                                preview.style.display = 'block'; // Show the preview image
                            }

                            if (file) {
                                reader.readAsDataURL(file);
                            } else {
                                preview.src = '#'; // Clear the preview image
                                preview.style.display = 'none'; // Hide the preview image
                            }
                        }
                        
                        
                         function changeImage(input) {
                            var preview = document.getElementById('imageUpload-preview');
                            var file = input.files[0];
                            var reader = new FileReader();

                            reader.onloadend = function () {
                                preview.src = reader.result;
                                preview.style.display = 'block'; // Show the preview image
                            }

                            if (file) {
                                reader.readAsDataURL(file);
                            } else {
                                preview.src = '#'; // Clear the preview image
                                preview.style.display = 'none'; // Hide the preview image
                            }
                        }











                        function checkWordCount(textarea) {
                            var maxWords = 300;
                            var wordCount = textarea.value.trim().split(/\s+/).length;

                            if (wordCount > maxWords) {
                                // If the word count exceeds the limit, truncate the content
                                var words = textarea.value.trim().split(/\s+/);
                                textarea.value = words.slice(0, maxWords).join(' ');
                                alert('Maximum word limit exceeded. Content has been truncated.');
                            }
                        }
                        /******************************************************************/
                        // Flag to track if the scrollbar is being interacted with
                        var scrollbarInteracted = false;

                        // Check if the form has unsaved changes
                        function formIsDirty() {
                            // Implement your logic here to check if the form is dirty
                            // For example, you can compare current form values with initial form values
                            // If there are unsaved changes, return true; otherwise, return false
                        }

                        // Attach event handler to the modal close event
                        $('#myModal').on('hide.bs.modal', function (e) {
                            // Check if the form is dirty and the scrollbar is not being interacted with
                            if (formIsDirty() && !scrollbarInteracted) {
                                // Prevent the modal from closing
                                e.preventDefault();

                                // Display a confirmation dialog
                                if (confirm("You have unsaved changes. Are you sure you want to close the form?")) {
                                    // If the user confirms, close the modal
                                    $('#myModal').modal('hide');
                                }
                            }
                        });

                        // Function to save the form data
                        function saveForm() {
                            // Perform form validation and save data to the server
                            // After successful save, close the modal
                            $('#myModal').modal('hide');
                        }

                        // Attach event handlers to track scrollbar interactions
                        $('#myModal').on('mousedown', function () {
                            scrollbarInteracted = true;
                        });

                        $(window).on('mouseup', function () {
                            scrollbarInteracted = false;
                        });
                        /******************************************************************/







                    </script>


                    <?php echo form_close(); ?>
</body>

</html>
