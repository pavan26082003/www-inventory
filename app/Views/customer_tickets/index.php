<div class="container-fluid">

<h2>Customer Tickets Demo</h2>

<div class="row">

<?php foreach($tickets as $ticket): ?>

<div class="col-md-4">

<div class="card shadow-sm mb-3">

<div class="card-body">

<h5>
#<?= $ticket['id']; ?> - <?= $ticket['title']; ?>
</h5>

<p>
<b>Customer:</b>
<?= $ticket['customer']; ?>
</p>

<p>
<b>Priority:</b>
<?= $ticket['priority']; ?>
</p>

<p>
<b>Status:</b>
<?= $ticket['status']; ?>
</p>


<a class="btn btn-primary"
href="<?= base_url('customer-tickets/view/'.$ticket['id']); ?>">
View Ticket
</a>

</div>

</div>

</div>

<?php endforeach; ?>

</div>

</div>
