<div class="card container-card" id="editlease">
    <div class="card-body">
        <h2 class="card-title">Edit Lease</h2>
        <form method="post">
            <div class="form-group">
                <label for="inp_dhcp_identifier">Enter DHCP Identifier (MAC Address):</label>
                <input type="text" class="form-control" name="dhcp_identifier" id="inp_dhcp_identifier"
                       value="##dhcp_identifier##">
            </div>
            <div class="form-group">
                <label for="inp_hostname">Enter IPv4 Address:</label>
                <input type="text" class="form-control" name="ipv4_address" id="inp_ipv4_address"
                       value="##ipv4_search##">
            </div>
            <div class="form-group">
                <label for="inp_hostname">Enter Hostname:</label>
                <input type="text" class="form-control" name="hostname" id="inp_hostname" value="##hostname##">
            </div>
            <div class="form-group">
                <label for="inp_hostname">Enter Expire-Date:</label>
                <input type="text" class="form-control" name="expire" id="inp_expire" value="##expire##">
            </div>
            <button type="submit" class="btn btn-primary">Update</button>
            <input type="hidden" name="edit_lease" value="1">
            <input type="hidden" name="id" value="##id##">

        </form>
    </div>
</div>
