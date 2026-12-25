<div id="page-content" class="page-wrapper clearfix scrollable-page">
    <div class="card">
        <div class="page-title clearfix">
            <h1><?php echo 'APIS'; ?></h1>
        </div>
        <div class="table-responsive">
            <table id="item-table" class="display" cellspacing="0" width="100%">
            </table>
        </div>
    </div>
</div>

<style>
    .scrollable-page {
        max-height: 500px; /* Set the maximum height as per your requirement */
        overflow-y: auto; /* Enable vertical scrolling */
    }
</style>

<script type="text/javascript">
    $(document).ready(function () {
        $("#item-table").appTable({
            source: '<?php echo_uri("items/list_data2/".$itemid) ?>',
            order: [[0, 'desc']],
            columns: [
                {title: "<?php echo 'Brand Name' ?>", "class": "w20p"},
                {title: "<?php echo 'Brand logo' ?>"},
                {title: "<?php echo 'product name' ?>"},
                {title: "<?php echo 'device image' ?>"},
                {title: "<?php echo 'model name' ?>"},
                {title: "<?php echo 'product description' ?>"},
                {title: "<?php echo 'Number of pages' ?>"},
                {title: "<?php echo 'Date' ?>"},
                {title: "<?php echo 'itemid' ?>"},
                {title: "<?php echo 'filename' ?>"},
                {title: "<?php echo 'apidate' ?>"},


                {title: "<?php echo 'Parameter Name' ?>", "class": "w20p"},
                {title: "<?php echo 'Command Dataflow' ?>"},
                {title: "<?php echo 'Command framesize' ?>"},
                {title: "<?php echo 'Command no of rows' ?>"},
                {title: "<?php echo 'Command frametrigger' ?>"},
                {title: "<?php echo 'Command multipleui' ?>"},
                {title: "<?php echo 'Command triggerui' ?>"},
                {title: "<?php echo 'Response Dataflow' ?>"},
                {title: "<?php echo 'Response Framesize' ?>"},
                {title: "<?php echo 'Response no of rows' ?>"},
                {title: "<?php echo 'Response Frametrigger' ?>"},
                {title: "<?php echo 'Response multipleui' ?>"},
                {title: "<?php echo 'Response triggerui' ?>"},
                {title: "<?php echo 'Error Dataflow' ?>"},
                {title: "<?php echo 'Error Framesize' ?>"},
                {title: "<?php echo 'Error no of rows' ?>"},
                {title: "<?php echo 'Error Frametrigger' ?>"},
                {title: "<?php echo 'Error multipleui' ?>"},
                {title: "<?php echo 'Error triggerui' ?>"},


 

                {title: "<?php echo'Command startBytePosition' ?>"},
                {title: "<?php echo 'Command endBytePosition' ?>"},
                {title: "<?php echo 'Command fieldDescription' ?>"},
                {title: "<?php echo 'Command numberOfBytes' ?>"},
                {title: "<?php echo 'Command bitSize' ?>"},
                {title: "<?php echo 'Command dataType' ?>"},
                {title: "<?php echo 'Command valueDefinition' ?>"},
                {title: "<?php echo 'Command displayValueMin' ?>", "class": "w20p"},
                {title: "<?php echo 'Command displayValueMax' ?>"},
                {title: "<?php echo 'Command valueInHexMin' ?>"},
                {title: "<?php echo 'Command valueInHexMax' ?>"},
                {title: "<?php echo 'Command uiType' ?>"},
                {title: "<?php echo 'Command uiId' ?>"},
                {title: "<?php echo 'Command uiPageNo' ?>"},
                {title: "<?php echo 'Command asperUI' ?>"},
                {title: "<?php echo 'Command Serial Number asperUI' ?>"},
                {title: "<?php echo 'Command asperuivalue' ?>"},
                {title: "<?php echo 'Command uiDescriptionInOut' ?>"},
                {title: "<?php echo 'Command sliderStepValue' ?>"},
                {title: "<?php echo 'Command defaultvalue' ?>"},
                {title: "<?php echo 'Command developerNotes' ?>"},



                {title: "<?php echo 'Response startBytePosition' ?>"},
                {title: "<?php echo 'Response endBytePosition' ?>"},
                {title: "<?php echo 'Response fieldDescription' ?>"},
                {title: "<?php echo 'Response numberOfBytes' ?>"},
                {title: "<?php echo 'Response bitSize' ?>"},
                {title: "<?php echo 'Response dataType' ?>"},
                {title: "<?php echo 'Response valueDefinition' ?>"},
                {title: "<?php echo 'Response displayValueMin' ?>", "class": "w20p"},
                {title: "<?php echo 'Response displayValueMax' ?>"},
                {title: "<?php echo 'Response valueInHexMin' ?>"},
                {title: "<?php echo 'Response valueInHexMax' ?>"},
                {title: "<?php echo 'Response uiType' ?>"},
                {title: "<?php echo 'Response uiId' ?>"},
                {title: "<?php echo 'Response uiPageNo' ?>"},
                {title: "<?php echo 'Response asperUI' ?>"},
                {title: "<?php echo 'Response Serial Number asperUI' ?>"},
                {title: "<?php echo 'Response asperuivalue' ?>"},
                {title: "<?php echo 'Response uiDescriptionInOut' ?>"},
                {title: "<?php echo 'Response sliderStepValue' ?>"},
                {title: "<?php echo 'Response defaultvalue' ?>"},
                {title: "<?php echo 'Response developerNotes' ?>"},




                {title: "<?php echo 'Error startBytePosition' ?>"},
                {title: "<?php echo 'Error endBytePosition' ?>"},
                {title: "<?php echo 'Error fieldDescription' ?>"},
                {title: "<?php echo 'Error numberOfBytes' ?>"},
                {title: "<?php echo 'Error bitSize' ?>"},
                {title: "<?php echo 'Error dataType' ?>"},
                {title: "<?php echo 'Error valueDefinition' ?>"},
                {title: "<?php echo 'Error displayValueMin' ?>", "class": "w20p"},
                {title: "<?php echo 'Error displayValueMax' ?>"},
                {title: "<?php echo 'Error valueInHexMin' ?>"},
                {title: "<?php echo 'Error valueInHexMax' ?>"},
                {title: "<?php echo 'Error uiType' ?>"},
                {title: "<?php echo 'Error uiId' ?>"},
                {title: "<?php echo 'Error uiPageNo' ?>"},
                {title: "<?php echo 'Error asperUI' ?>"},
                {title: "<?php echo 'Error Serial Number asperUI' ?>"},
                {title: "<?php echo 'Error asperuivalue' ?>"},
                {title: "<?php echo 'Error uiDescriptionInOut' ?>"},
                {title: "<?php echo 'Error sliderStepValue' ?>"},
                {title: "<?php echo 'Error defaultvalue' ?>"},
                {title: "<?php echo 'Error developerNotes' ?>"},
 
                {title: "<?php echo 'user Id' ?>"},

                

                
                {title: "<i data-feather='menu' class='icon-16'></i>", "class": "text-center option w100"}
            ],
            printColumns: [0, 1, 2, 3],
            xlsColumns: [0, 1, 2, 3]
        });
    });
</script>
