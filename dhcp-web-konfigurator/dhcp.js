const baseUrl = window.location.origin + window.location.pathname;


if (document.getElementById('hostDataTable')) {
    let forcedSearch = false;
    let savedSearch = sessionStorage.getItem("dhcpSearchValue");

    let savedPage = sessionStorage.getItem("dhcpCurrentPage");

    dt = $('#hostDataTable').DataTable({
        ajax: {
            url: baseUrl + '?page=host&ajax=1&action=getHostData',
            data: function (d) {
                d.selectedDb = $('input[name="selectedDb"]').val();
            }
        },
        language: {
            url: 'https://cdn.datatables.net/plug-ins/2.0.8/i18n/de-DE.json',
        },
        processing: true,
        serverSide: true,
        order: [[3, 'asc']],
        dom: '<"top d-flex justify-content-end align-items-center gap-2"f<"customSearchButton">>rt<"bottom d-flex justify-content-between"ip>',
        columns: [
            { searchable: false, visible: false, orderable: false },
            {},
            {},
            {},
            {},
            {}
        ],
        columnDefs: [
            {},
            {},
            {},
            {},
            {},
            {}
        ]
    });

    $(document).on('click', '#rerunSearch', function () {
        const currentSearch = dt.search();

        if (currentSearch) {
            forcedSearch = true;
            dt.search(currentSearch).draw();
            searchInServers(currentSearch);
        }
    });

    dt.on('init', function (){
        insertSearchButton();

        if (savedSearch) {
            dt.search(savedSearch).draw();
        }
        if (savedPage !== null) {
            dt.page(parseInt(savedPage)).draw(false);
        }
        if(typeof callDatatableSearch !== "undefined"){
            callDatatableSearch();
        }
    });

    if (savedPage !== null && dt) {

        dt.page(parseInt(savedPage)).draw(false);
    }
    dt.on('search.dt', function () {
        if (forcedSearch === false) {
            searchInServers(dt.search());
        }
    });

    dt.on('draw', function (){
        insertSearchButton();
        forcedSearch = false;
    });


    $(document).on("click", "button, .btn, a", function () {
        let currentPage = dt.page();
        sessionStorage.setItem("dhcpCurrentPage", currentPage);
    });


    $(document).on("click", ".navbar-brand, .dropdown-item", resetPage);
    $(document).on("click", ".navbar-brand, .dropdown-item", resetSearch);

}

function insertSearchButton() {
    if ($('#rerunSearch').length === 0) {
        $('div.customSearchButton').html(`
            <button id="rerunSearch" class="btn btn-outline-secondary">
                🔍 
            </button>
        `);
    }
}
function resetSearch() {
    sessionStorage.removeItem("dhcpSearchValue");

    if (dt) {
        dt.search('').draw();
    }
}

function resetPage(){
    sessionStorage.removeItem("dhcpCurrentPage");
}


function setInputs(mac, ip, name) {
    $('#inp_dhcp_identifier').val(mac);
    $('#inp_ipv4_address').val(ip);
    $('#inp_hostname').val(name);
    setTimeout(
        function() {
            checkrange($('#inp_ipv4_address'));
        }, 100
    );

}

const ip4ToInt = ip => ip.split('.').reduce((int, oct) => (int << 8) + parseInt(oct, 10), 0) >>> 0;

const isIp4InCidr = ip => cidr => {
    const [range, bits = 32] = cidr.split('/');
    const mask = ~(2 ** (32 - bits) - 1);
    return (ip4ToInt(ip) & mask) === (ip4ToInt(range) & mask);
};

const isIp4InCidrs = (ip, cidrs) => cidrs.some(isIp4InCidr(ip));
function isValidIpv4Addr(ip) {
    return /^(?=\d+\.\d+\.\d+\.\d+$)(?:(?:25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9][0-9]|[0-9])\.?){4}$/.test(ip);

}
function checkrange(inp) {
    $('#serverRanges span').attr('class', '');
    const ip = $(inp).val();
    if (isValidIpv4Addr(ip)) {
        $('#serverRanges span').each(function (ix, el) {
            const range = $(el).text();
            if (isIp4InCidrs(ip,[range])) {
                $(el).attr('class', 'match');
            } else {
                $(el).attr('class', 'no-match');
            }
        });
    }

}


function searchInServers(searchVal) {
    $('#searchinserver').html("").hide();

    if (typeof searchVal == "undefined" || searchVal === "") {
        return;
    }

    sessionStorage.setItem("dhcpSearchValue", searchVal);

    $.ajax({
        url: baseUrl +  "?page=host&ajax=1&action=searchInServers&searchValue=" + searchVal,
    }).done(function( data ) {
        $('#searchinserver').html(data).show();
    });

}