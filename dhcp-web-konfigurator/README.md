# DHCP Web Configurator

A web interface for managing static DHCP reservations on the company's six [Kea DHCP](https://www.isc.org/kea/) servers, one each for the headquarters, the branches and the warehouses.

Kea stores its host reservations in MySQL. Before this tool, IT staff edited those tables by hand, converting MAC addresses to binary and IPs to integers in their heads. The configurator gives them a searchable overview of reservations and active leases, and validates every change before it is written.

## Features

- **Server selection:** one Kea database per location.
- **Server-side paginated table** (DataTables) that combines static reservations **and** active leases, so you can see at a glance which devices have a fixed address.
- **Create, edit and delete reservations:** you can also turn an active lease into a reservation with one click.
- **Validation:** MAC and IP format, IP inside one of the server's subnets (the subnet ID is assigned automatically), no duplicate MAC, IP or hostname.
- **Search across all servers** at once, by hostname, MAC or IP.
- **Delete leases**, e.g. to force a device to request a new address.
- **Optional links** to an inventory system (e.g. GLPI) for every MAC, IP and hostname.

## Run the demo

```bash
docker compose up --build
```

Open http://localhost:8083 and log in with **`adm` / `demo`**.

The demo contains six fictitious locations with subnets from `192.168.0.0/16`, plus a few hundred sample reservations and leases. Things to try:

- Add a host with an IP outside the subnet and watch the validation reject it.
- Click "Host Anlegen" on a lease to turn it into a reservation.
- Search for `scanner` across all servers.

In production, the tool can also read the subnet configuration directly from each Kea server over SSH. This is disabled in demo mode; the subnets are defined in `config/demo/*.conf`.

## Configuration

| Variable | Purpose |
|---|---|
| `APP_ENV` | `demo` or `prod` |
| `DB_HOST` / `DB_USER` / `DB_PASS` | Defaults for the login database and all Kea databases |
| `DHCP_CONFIG_DIR` | Directory with one JSON file per DHCP server (`schema`, `subnets`, optional `host`/`user`/`pass`) |
| `INVENTORY_SEARCH_URL` | Optional URL prefix for inventory search links, e.g. `https://glpi.example.org/front/search.php?globalsearch=` |

## Project structure

```
index.php                Front controller
DhcpHostController.php   Host and lease actions, DataTables endpoint
DhcpHostTable.php        SQL and validation
DhcpSettings.php         Server list and configuration
SSP*.class.php           DataTables server-side processing (MIT)
config/demo/             Demo configuration of the six Kea servers
docker/initdb/           Simplified Kea schema and fictitious sample data
```
