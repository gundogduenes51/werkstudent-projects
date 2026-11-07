-- ==================================================================
-- Demo-Datenbanken für den DHCP-Web-Konfigurator
-- Je DHCP-Server eine Kea-Datenbank (vereinfachtes Kea-Schema: hosts, lease4)
-- Alle Hostnamen, MAC- und IP-Adressen sind frei erfunden.
-- ==================================================================
SET NAMES utf8mb4;

CREATE DATABASE wws CHARACTER SET utf8mb4;
CREATE TABLE wws.pw (
  pw_us   VARCHAR(16)  NOT NULL PRIMARY KEY,
  pw_nam  VARCHAR(100) NOT NULL,
  pw_pw   VARCHAR(64)  NULL,
  pw_exdt DATETIME     NOT NULL
);
CREATE TABLE wws.env (
  env_key   VARCHAR(64)  NOT NULL PRIMARY KEY,
  env_value VARCHAR(255) NOT NULL
);
-- Demo-Login: adm / demo
INSERT INTO wws.pw VALUES ('adm', 'Demo Admin', PASSWORD('demo'), '2099-12-31 00:00:00');
INSERT INTO wws.env VALUES ('WebPermDhcp', 'adm');

CREATE USER IF NOT EXISTS 'dhcpweb'@'%' IDENTIFIED BY 'dhcpweb_demo_pw';
GRANT SELECT ON wws.pw  TO 'dhcpweb'@'%';
GRANT SELECT ON wws.env TO 'dhcpweb'@'%';


-- ------------------------------------------------------------------
-- dhcp-hq
-- ------------------------------------------------------------------
CREATE DATABASE kea_hq CHARACTER SET utf8mb4;
CREATE TABLE kea_hq.hosts (
  host_id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dhcp_identifier      VARBINARY(255) NOT NULL,
  dhcp_identifier_type TINYINT        NOT NULL DEFAULT 0,
  dhcp4_subnet_id      INT UNSIGNED   NULL,
  ipv4_address         INT UNSIGNED   NULL,
  hostname             VARCHAR(255)   NULL,
  UNIQUE KEY key_dhcp4_identifier_subnet_id (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id),
  UNIQUE KEY key_dhcp4_ipv4_address_subnet_id (ipv4_address, dhcp4_subnet_id)
);
CREATE TABLE kea_hq.lease4 (
  address        INT UNSIGNED  NOT NULL PRIMARY KEY,
  hwaddr         VARBINARY(20) NULL,
  valid_lifetime INT UNSIGNED  NULL,
  expire         TIMESTAMP     NULL,
  subnet_id      INT UNSIGNED  NULL,
  hostname       VARCHAR(255)  NULL
);
-- Vereinigung aus festen Reservierungen (hosts) und aktiven Leases (lease4)
CREATE VIEW kea_hq.view_hosts_vs_lease AS
  SELECT h.ipv4_address AS ipv4, h.host_id, h.dhcp_identifier AS mac,
         INET_NTOA(h.ipv4_address) AS ipv4_string, h.hostname, l.expire
    FROM kea_hq.hosts h
    LEFT JOIN kea_hq.lease4 l ON l.address = h.ipv4_address
  UNION ALL
  SELECT l.address AS ipv4, NULL AS host_id, l.hwaddr AS mac,
         INET_NTOA(l.address) AS ipv4_string, l.hostname, l.expire
    FROM kea_hq.lease4 l
    LEFT JOIN kea_hq.hosts h ON h.ipv4_address = l.address
   WHERE h.host_id IS NULL;
GRANT SELECT, INSERT, UPDATE, DELETE ON kea_hq.* TO 'dhcpweb'@'%';

INSERT INTO kea_hq.hosts (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id, ipv4_address, hostname) VALUES
  (X'2051159A0F89', 0, 1, INET_ATON('192.168.10.85'), 'pc-buero-hq-101'),
  (X'CAE344BB3112', 0, 1, INET_ATON('192.168.10.79'), 'tel-hq-101'),
  (X'DF9AD7C5B3D0', 0, 1, INET_ATON('192.168.10.26'), 'drucker-hq-101'),
  (X'8F53A7356C88', 0, 1, INET_ATON('192.168.10.57'), 'pc-buero-hq-102'),
  (X'F72DB022D24D', 0, 1, INET_ATON('192.168.10.87'), 'tel-hq-102'),
  (X'3C1617C1A98E', 0, 1, INET_ATON('192.168.10.70'), 'tel-hq-103'),
  (X'0327371065D0', 0, 1, INET_ATON('192.168.10.90'), 'drucker-hq-102'),
  (X'15ADA0B846C1', 0, 1, INET_ATON('192.168.10.84'), 'nb-buero-hq-101'),
  (X'348ADC799ADF', 0, 1, INET_ATON('192.168.10.18'), 'tel-hq-104'),
  (X'AD05D4A10AC0', 0, 1, INET_ATON('192.168.10.11'), 'drucker-hq-103'),
  (X'1EAAEEB4B48E', 0, 1, INET_ATON('192.168.10.43'), 'nb-buero-hq-102'),
  (X'1F0ABD80E998', 0, 1, INET_ATON('192.168.10.80'), 'pc-buero-hq-103'),
  (X'BA5EA0BD8799', 0, 1, INET_ATON('192.168.10.39'), 'nb-buero-hq-103'),
  (X'0D439E71897A', 0, 1, INET_ATON('192.168.10.34'), 'pc-buero-hq-104'),
  (X'3134A4AA72E0', 0, 1, INET_ATON('192.168.10.60'), 'tel-hq-105'),
  (X'28AC6FE68A73', 0, 1, INET_ATON('192.168.10.91'), 'nb-buero-hq-104'),
  (X'61A15D8EAE2B', 0, 1, INET_ATON('192.168.10.29'), 'pc-buero-hq-105'),
  (X'42D7958AEDB1', 0, 1, INET_ATON('192.168.10.76'), 'drucker-hq-104'),
  (X'D6D112D34F66', 0, 1, INET_ATON('192.168.10.59'), 'drucker-hq-105'),
  (X'3402F24978C7', 0, 2, INET_ATON('192.168.11.98'), 'drucker-hq-201'),
  (X'C05B0CAE3E0D', 0, 2, INET_ATON('192.168.11.63'), 'pc-buero-hq-201'),
  (X'91992D127A36', 0, 2, INET_ATON('192.168.11.68'), 'tel-hq-201'),
  (X'A65C277B5C7F', 0, 2, INET_ATON('192.168.11.12'), 'pc-buero-hq-202'),
  (X'81BCCBB3D62A', 0, 2, INET_ATON('192.168.11.41'), 'tel-hq-202'),
  (X'52D4F74FCD4C', 0, 2, INET_ATON('192.168.11.37'), 'tel-hq-203'),
  (X'E25F4588654B', 0, 2, INET_ATON('192.168.11.78'), 'tel-hq-204'),
  (X'97D3886F9D0B', 0, 2, INET_ATON('192.168.11.44'), 'nb-buero-hq-201'),
  (X'58B87AA4F749', 0, 2, INET_ATON('192.168.11.85'), 'nb-buero-hq-202'),
  (X'69EF0EF625CC', 0, 2, INET_ATON('192.168.11.19'), 'tel-hq-205'),
  (X'EF7578236F82', 0, 2, INET_ATON('192.168.11.64'), 'pc-buero-hq-203'),
  (X'465F12825617', 0, 2, INET_ATON('192.168.11.38'), 'drucker-hq-202'),
  (X'2B3C2F879512', 0, 2, INET_ATON('192.168.11.89'), 'pc-buero-hq-204'),
  (X'030FABA9DFC2', 0, 2, INET_ATON('192.168.11.26'), 'drucker-hq-203'),
  (X'C840A33D8C27', 0, 2, INET_ATON('192.168.11.13'), 'tel-hq-206'),
  (X'E08031BFBCE6', 0, 2, INET_ATON('192.168.11.51'), 'pc-buero-hq-205'),
  (X'36AD3AFCB41E', 0, 2, INET_ATON('192.168.11.57'), 'drucker-hq-204'),
  (X'4C5BBDE83F37', 0, 2, INET_ATON('192.168.11.81'), 'nb-buero-hq-203'),
  (X'A9D7995FEAF6', 0, 2, INET_ATON('192.168.11.43'), 'nb-buero-hq-204'),
  (X'365CC8B73388', 0, 2, INET_ATON('192.168.11.25'), 'pc-buero-hq-206'),
  (X'15F58A7EB5AA', 0, 2, INET_ATON('192.168.11.69'), 'nb-buero-hq-205'),
  (X'23B4FE394D8A', 0, 2, INET_ATON('192.168.11.80'), 'tel-hq-207'),
  (X'395E60D5C841', 0, 2, INET_ATON('192.168.11.77'), 'pc-buero-hq-207'),
  (X'63575B6780BD', 0, 2, INET_ATON('192.168.11.58'), 'tel-hq-208'),
  (X'E3D0C4A19EFE', 0, 2, INET_ATON('192.168.11.23'), 'pc-buero-hq-208');

INSERT INTO kea_hq.lease4 (address, hwaddr, valid_lifetime, expire, subnet_id, hostname) VALUES
  (INET_ATON('192.168.10.85'), X'2051159A0F89', 86400, NOW() + INTERVAL 13 HOUR, 1, 'pc-buero-hq-101'),
  (INET_ATON('192.168.10.79'), X'CAE344BB3112', 86400, NOW() + INTERVAL 7 HOUR, 1, 'tel-hq-101'),
  (INET_ATON('192.168.10.26'), X'DF9AD7C5B3D0', 86400, NOW() + INTERVAL 11 HOUR, 1, 'drucker-hq-101'),
  (INET_ATON('192.168.10.57'), X'8F53A7356C88', 86400, NOW() + INTERVAL 3 HOUR, 1, 'pc-buero-hq-102'),
  (INET_ATON('192.168.10.87'), X'F72DB022D24D', 86400, NOW() + INTERVAL 14 HOUR, 1, 'tel-hq-102'),
  (INET_ATON('192.168.10.70'), X'3C1617C1A98E', 86400, NOW() + INTERVAL 2 HOUR, 1, 'tel-hq-103'),
  (INET_ATON('192.168.10.90'), X'0327371065D0', 86400, NOW() + INTERVAL 9 HOUR, 1, 'drucker-hq-102'),
  (INET_ATON('192.168.10.84'), X'15ADA0B846C1', 86400, NOW() + INTERVAL 17 HOUR, 1, 'nb-buero-hq-101'),
  (INET_ATON('192.168.10.80'), X'1F0ABD80E998', 86400, NOW() + INTERVAL 11 HOUR, 1, 'pc-buero-hq-103'),
  (INET_ATON('192.168.10.34'), X'0D439E71897A', 86400, NOW() + INTERVAL 22 HOUR, 1, 'pc-buero-hq-104'),
  (INET_ATON('192.168.10.59'), X'D6D112D34F66', 86400, NOW() + INTERVAL 20 HOUR, 1, 'drucker-hq-105'),
  (INET_ATON('192.168.10.171'), X'AE7422923D7D', 3600, NOW() + INTERVAL 7 MINUTE, 1, NULL),
  (INET_ATON('192.168.10.191'), X'65DC1906F63D', 3600, NOW() + INTERVAL 15 MINUTE, 1, 'client-191'),
  (INET_ATON('192.168.10.128'), X'7A0AD31B3AAE', 3600, NOW() + INTERVAL 13 MINUTE, 1, NULL),
  (INET_ATON('192.168.10.104'), X'F41FB471653E', 3600, NOW() + INTERVAL 39 MINUTE, 1, 'client-104'),
  (INET_ATON('192.168.10.195'), X'3D577A8C4103', 3600, NOW() + INTERVAL 36 MINUTE, 1, 'client-195'),
  (INET_ATON('192.168.10.158'), X'CC198A7F89D8', 3600, NOW() + INTERVAL 8 MINUTE, 1, 'client-158'),
  (INET_ATON('192.168.10.196'), X'001C40173F19', 3600, NOW() + INTERVAL 9 MINUTE, 1, 'client-196'),
  (INET_ATON('192.168.10.184'), X'102CFAA150A1', 3600, NOW() + INTERVAL 9 MINUTE, 1, NULL),
  (INET_ATON('192.168.10.166'), X'C79BB88761A8', 3600, NOW() + INTERVAL 32 MINUTE, 1, NULL),
  (INET_ATON('192.168.10.136'), X'01C2285B15BF', 3600, NOW() + INTERVAL 34 MINUTE, 1, 'client-136'),
  (INET_ATON('192.168.10.169'), X'C216DC1BBEFE', 3600, NOW() + INTERVAL 53 MINUTE, 1, 'client-169'),
  (INET_ATON('192.168.11.98'), X'3402F24978C7', 86400, NOW() + INTERVAL 3 HOUR, 2, 'drucker-hq-201'),
  (INET_ATON('192.168.11.68'), X'91992D127A36', 86400, NOW() + INTERVAL 4 HOUR, 2, 'tel-hq-201'),
  (INET_ATON('192.168.11.12'), X'A65C277B5C7F', 86400, NOW() + INTERVAL 23 HOUR, 2, 'pc-buero-hq-202'),
  (INET_ATON('192.168.11.41'), X'81BCCBB3D62A', 86400, NOW() + INTERVAL 8 HOUR, 2, 'tel-hq-202'),
  (INET_ATON('192.168.11.37'), X'52D4F74FCD4C', 86400, NOW() + INTERVAL 16 HOUR, 2, 'tel-hq-203'),
  (INET_ATON('192.168.11.78'), X'E25F4588654B', 86400, NOW() + INTERVAL 11 HOUR, 2, 'tel-hq-204'),
  (INET_ATON('192.168.11.44'), X'97D3886F9D0B', 86400, NOW() + INTERVAL 13 HOUR, 2, 'nb-buero-hq-201'),
  (INET_ATON('192.168.11.85'), X'58B87AA4F749', 86400, NOW() + INTERVAL 23 HOUR, 2, 'nb-buero-hq-202'),
  (INET_ATON('192.168.11.64'), X'EF7578236F82', 86400, NOW() + INTERVAL 7 HOUR, 2, 'pc-buero-hq-203'),
  (INET_ATON('192.168.11.38'), X'465F12825617', 86400, NOW() + INTERVAL 14 HOUR, 2, 'drucker-hq-202'),
  (INET_ATON('192.168.11.89'), X'2B3C2F879512', 86400, NOW() + INTERVAL 19 HOUR, 2, 'pc-buero-hq-204'),
  (INET_ATON('192.168.11.26'), X'030FABA9DFC2', 86400, NOW() + INTERVAL 7 HOUR, 2, 'drucker-hq-203'),
  (INET_ATON('192.168.11.51'), X'E08031BFBCE6', 86400, NOW() + INTERVAL 22 HOUR, 2, 'pc-buero-hq-205'),
  (INET_ATON('192.168.11.43'), X'A9D7995FEAF6', 86400, NOW() + INTERVAL 6 HOUR, 2, 'nb-buero-hq-204'),
  (INET_ATON('192.168.11.25'), X'365CC8B73388', 86400, NOW() + INTERVAL 2 HOUR, 2, 'pc-buero-hq-206'),
  (INET_ATON('192.168.11.80'), X'23B4FE394D8A', 86400, NOW() + INTERVAL 22 HOUR, 2, 'tel-hq-207'),
  (INET_ATON('192.168.11.77'), X'395E60D5C841', 86400, NOW() + INTERVAL 5 HOUR, 2, 'pc-buero-hq-207'),
  (INET_ATON('192.168.11.185'), X'77FB58EB6563', 3600, NOW() + INTERVAL 55 MINUTE, 2, 'client-185'),
  (INET_ATON('192.168.11.161'), X'12E339914E45', 3600, NOW() + INTERVAL 34 MINUTE, 2, 'client-161'),
  (INET_ATON('192.168.11.103'), X'190DB87727FF', 3600, NOW() + INTERVAL 39 MINUTE, 2, NULL),
  (INET_ATON('192.168.11.176'), X'ADA5A8B04429', 3600, NOW() + INTERVAL 59 MINUTE, 2, 'client-176'),
  (INET_ATON('192.168.11.124'), X'1128AF692066', 3600, NOW() + INTERVAL 32 MINUTE, 2, 'client-124'),
  (INET_ATON('192.168.11.193'), X'71F8A13715D1', 3600, NOW() + INTERVAL 9 MINUTE, 2, 'client-193'),
  (INET_ATON('192.168.11.181'), X'52C8FEF222D8', 3600, NOW() + INTERVAL 18 MINUTE, 2, 'client-181'),
  (INET_ATON('192.168.11.100'), X'9B0BEDEACDE0', 3600, NOW() + INTERVAL 16 MINUTE, 2, 'client-100'),
  (INET_ATON('192.168.11.113'), X'1383BBBDE5B9', 3600, NOW() + INTERVAL 43 MINUTE, 2, 'client-113');


-- ------------------------------------------------------------------
-- dhcp-branch-1
-- ------------------------------------------------------------------
CREATE DATABASE kea_branch1 CHARACTER SET utf8mb4;
CREATE TABLE kea_branch1.hosts (
  host_id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dhcp_identifier      VARBINARY(255) NOT NULL,
  dhcp_identifier_type TINYINT        NOT NULL DEFAULT 0,
  dhcp4_subnet_id      INT UNSIGNED   NULL,
  ipv4_address         INT UNSIGNED   NULL,
  hostname             VARCHAR(255)   NULL,
  UNIQUE KEY key_dhcp4_identifier_subnet_id (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id),
  UNIQUE KEY key_dhcp4_ipv4_address_subnet_id (ipv4_address, dhcp4_subnet_id)
);
CREATE TABLE kea_branch1.lease4 (
  address        INT UNSIGNED  NOT NULL PRIMARY KEY,
  hwaddr         VARBINARY(20) NULL,
  valid_lifetime INT UNSIGNED  NULL,
  expire         TIMESTAMP     NULL,
  subnet_id      INT UNSIGNED  NULL,
  hostname       VARCHAR(255)  NULL
);
-- Vereinigung aus festen Reservierungen (hosts) und aktiven Leases (lease4)
CREATE VIEW kea_branch1.view_hosts_vs_lease AS
  SELECT h.ipv4_address AS ipv4, h.host_id, h.dhcp_identifier AS mac,
         INET_NTOA(h.ipv4_address) AS ipv4_string, h.hostname, l.expire
    FROM kea_branch1.hosts h
    LEFT JOIN kea_branch1.lease4 l ON l.address = h.ipv4_address
  UNION ALL
  SELECT l.address AS ipv4, NULL AS host_id, l.hwaddr AS mac,
         INET_NTOA(l.address) AS ipv4_string, l.hostname, l.expire
    FROM kea_branch1.lease4 l
    LEFT JOIN kea_branch1.hosts h ON h.ipv4_address = l.address
   WHERE h.host_id IS NULL;
GRANT SELECT, INSERT, UPDATE, DELETE ON kea_branch1.* TO 'dhcpweb'@'%';

INSERT INTO kea_branch1.hosts (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id, ipv4_address, hostname) VALUES
  (X'560E473856E2', 0, 1, INET_ATON('192.168.21.36'), 'drucker-branch1-101'),
  (X'CEE5A2D0101A', 0, 1, INET_ATON('192.168.21.43'), 'kasse-branch1-101'),
  (X'FC0D707B30C7', 0, 1, INET_ATON('192.168.21.57'), 'pc-filiale-branch1-101'),
  (X'3BB13F1A948C', 0, 1, INET_ATON('192.168.21.28'), 'pc-filiale-branch1-102'),
  (X'99FA7F880FAC', 0, 1, INET_ATON('192.168.21.68'), 'pc-filiale-branch1-103'),
  (X'A22F1DDE2D01', 0, 1, INET_ATON('192.168.21.78'), 'pc-filiale-branch1-104'),
  (X'095712F61B60', 0, 1, INET_ATON('192.168.21.34'), 'kasse-branch1-102'),
  (X'66F4AEF5B311', 0, 1, INET_ATON('192.168.21.30'), 'pc-filiale-branch1-105'),
  (X'C92C965ED33A', 0, 1, INET_ATON('192.168.21.12'), 'drucker-branch1-102'),
  (X'CE59C5B75EB9', 0, 1, INET_ATON('192.168.21.31'), 'pc-filiale-branch1-106'),
  (X'75E3F6B08956', 0, 1, INET_ATON('192.168.21.84'), 'pc-filiale-branch1-107'),
  (X'C6F9154E570B', 0, 1, INET_ATON('192.168.21.61'), 'drucker-branch1-103');

INSERT INTO kea_branch1.lease4 (address, hwaddr, valid_lifetime, expire, subnet_id, hostname) VALUES
  (INET_ATON('192.168.21.36'), X'560E473856E2', 86400, NOW() + INTERVAL 2 HOUR, 1, 'drucker-branch1-101'),
  (INET_ATON('192.168.21.43'), X'CEE5A2D0101A', 86400, NOW() + INTERVAL 2 HOUR, 1, 'kasse-branch1-101'),
  (INET_ATON('192.168.21.57'), X'FC0D707B30C7', 86400, NOW() + INTERVAL 6 HOUR, 1, 'pc-filiale-branch1-101'),
  (INET_ATON('192.168.21.78'), X'A22F1DDE2D01', 86400, NOW() + INTERVAL 22 HOUR, 1, 'pc-filiale-branch1-104'),
  (INET_ATON('192.168.21.30'), X'66F4AEF5B311', 86400, NOW() + INTERVAL 20 HOUR, 1, 'pc-filiale-branch1-105'),
  (INET_ATON('192.168.21.12'), X'C92C965ED33A', 86400, NOW() + INTERVAL 18 HOUR, 1, 'drucker-branch1-102'),
  (INET_ATON('192.168.21.84'), X'75E3F6B08956', 86400, NOW() + INTERVAL 20 HOUR, 1, 'pc-filiale-branch1-107'),
  (INET_ATON('192.168.21.197'), X'791C18E6EEAA', 3600, NOW() + INTERVAL 28 MINUTE, 1, NULL),
  (INET_ATON('192.168.21.188'), X'63CC35AD9F38', 3600, NOW() + INTERVAL 33 MINUTE, 1, NULL),
  (INET_ATON('192.168.21.186'), X'6B7B184E4905', 3600, NOW() + INTERVAL 12 MINUTE, 1, NULL),
  (INET_ATON('192.168.21.184'), X'6A70D6A360EF', 3600, NOW() + INTERVAL 16 MINUTE, 1, 'client-184'),
  (INET_ATON('192.168.21.112'), X'15390C336682', 3600, NOW() + INTERVAL 10 MINUTE, 1, NULL),
  (INET_ATON('192.168.21.140'), X'CC7237F8B1CE', 3600, NOW() + INTERVAL 43 MINUTE, 1, 'client-140');


-- ------------------------------------------------------------------
-- dhcp-branch-2
-- ------------------------------------------------------------------
CREATE DATABASE kea_branch2 CHARACTER SET utf8mb4;
CREATE TABLE kea_branch2.hosts (
  host_id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dhcp_identifier      VARBINARY(255) NOT NULL,
  dhcp_identifier_type TINYINT        NOT NULL DEFAULT 0,
  dhcp4_subnet_id      INT UNSIGNED   NULL,
  ipv4_address         INT UNSIGNED   NULL,
  hostname             VARCHAR(255)   NULL,
  UNIQUE KEY key_dhcp4_identifier_subnet_id (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id),
  UNIQUE KEY key_dhcp4_ipv4_address_subnet_id (ipv4_address, dhcp4_subnet_id)
);
CREATE TABLE kea_branch2.lease4 (
  address        INT UNSIGNED  NOT NULL PRIMARY KEY,
  hwaddr         VARBINARY(20) NULL,
  valid_lifetime INT UNSIGNED  NULL,
  expire         TIMESTAMP     NULL,
  subnet_id      INT UNSIGNED  NULL,
  hostname       VARCHAR(255)  NULL
);
-- Vereinigung aus festen Reservierungen (hosts) und aktiven Leases (lease4)
CREATE VIEW kea_branch2.view_hosts_vs_lease AS
  SELECT h.ipv4_address AS ipv4, h.host_id, h.dhcp_identifier AS mac,
         INET_NTOA(h.ipv4_address) AS ipv4_string, h.hostname, l.expire
    FROM kea_branch2.hosts h
    LEFT JOIN kea_branch2.lease4 l ON l.address = h.ipv4_address
  UNION ALL
  SELECT l.address AS ipv4, NULL AS host_id, l.hwaddr AS mac,
         INET_NTOA(l.address) AS ipv4_string, l.hostname, l.expire
    FROM kea_branch2.lease4 l
    LEFT JOIN kea_branch2.hosts h ON h.ipv4_address = l.address
   WHERE h.host_id IS NULL;
GRANT SELECT, INSERT, UPDATE, DELETE ON kea_branch2.* TO 'dhcpweb'@'%';

INSERT INTO kea_branch2.hosts (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id, ipv4_address, hostname) VALUES
  (X'24BAD8226D7F', 0, 1, INET_ATON('192.168.22.47'), 'pc-filiale-branch2-101'),
  (X'78DCE02B806F', 0, 1, INET_ATON('192.168.22.86'), 'pc-filiale-branch2-102'),
  (X'6FEDD6BC61D1', 0, 1, INET_ATON('192.168.22.66'), 'drucker-branch2-101'),
  (X'1195095E310E', 0, 1, INET_ATON('192.168.22.58'), 'pc-filiale-branch2-103'),
  (X'1FF114636A8D', 0, 1, INET_ATON('192.168.22.36'), 'pc-filiale-branch2-104'),
  (X'EF64934934E3', 0, 1, INET_ATON('192.168.22.24'), 'pc-filiale-branch2-105'),
  (X'27694EF991C0', 0, 1, INET_ATON('192.168.22.79'), 'pc-filiale-branch2-106'),
  (X'BE52DC9FEDF2', 0, 1, INET_ATON('192.168.22.10'), 'drucker-branch2-102'),
  (X'B893920FEDBF', 0, 1, INET_ATON('192.168.22.69'), 'kasse-branch2-101'),
  (X'7C0507434C0A', 0, 1, INET_ATON('192.168.22.48'), 'pc-filiale-branch2-107'),
  (X'68EEB5B911FA', 0, 1, INET_ATON('192.168.22.92'), 'kasse-branch2-102'),
  (X'DDAD1A30E69F', 0, 1, INET_ATON('192.168.22.19'), 'pc-filiale-branch2-108'),
  (X'D685AD160FDB', 0, 1, INET_ATON('192.168.22.53'), 'pc-filiale-branch2-109'),
  (X'7E45D3AC448F', 0, 1, INET_ATON('192.168.22.54'), 'kasse-branch2-103'),
  (X'F81EEBEFD4BD', 0, 1, INET_ATON('192.168.22.34'), 'kasse-branch2-104');

INSERT INTO kea_branch2.lease4 (address, hwaddr, valid_lifetime, expire, subnet_id, hostname) VALUES
  (INET_ATON('192.168.22.47'), X'24BAD8226D7F', 86400, NOW() + INTERVAL 2 HOUR, 1, 'pc-filiale-branch2-101'),
  (INET_ATON('192.168.22.86'), X'78DCE02B806F', 86400, NOW() + INTERVAL 7 HOUR, 1, 'pc-filiale-branch2-102'),
  (INET_ATON('192.168.22.66'), X'6FEDD6BC61D1', 86400, NOW() + INTERVAL 14 HOUR, 1, 'drucker-branch2-101'),
  (INET_ATON('192.168.22.36'), X'1FF114636A8D', 86400, NOW() + INTERVAL 2 HOUR, 1, 'pc-filiale-branch2-104'),
  (INET_ATON('192.168.22.24'), X'EF64934934E3', 86400, NOW() + INTERVAL 14 HOUR, 1, 'pc-filiale-branch2-105'),
  (INET_ATON('192.168.22.10'), X'BE52DC9FEDF2', 86400, NOW() + INTERVAL 18 HOUR, 1, 'drucker-branch2-102'),
  (INET_ATON('192.168.22.48'), X'7C0507434C0A', 86400, NOW() + INTERVAL 2 HOUR, 1, 'pc-filiale-branch2-107'),
  (INET_ATON('192.168.22.92'), X'68EEB5B911FA', 86400, NOW() + INTERVAL 1 HOUR, 1, 'kasse-branch2-102'),
  (INET_ATON('192.168.22.19'), X'DDAD1A30E69F', 86400, NOW() + INTERVAL 22 HOUR, 1, 'pc-filiale-branch2-108'),
  (INET_ATON('192.168.22.53'), X'D685AD160FDB', 86400, NOW() + INTERVAL 22 HOUR, 1, 'pc-filiale-branch2-109'),
  (INET_ATON('192.168.22.54'), X'7E45D3AC448F', 86400, NOW() + INTERVAL 2 HOUR, 1, 'kasse-branch2-103'),
  (INET_ATON('192.168.22.34'), X'F81EEBEFD4BD', 86400, NOW() + INTERVAL 6 HOUR, 1, 'kasse-branch2-104'),
  (INET_ATON('192.168.22.123'), X'E3E88E82E790', 3600, NOW() + INTERVAL 38 MINUTE, 1, NULL),
  (INET_ATON('192.168.22.109'), X'A14713D2F876', 3600, NOW() + INTERVAL 57 MINUTE, 1, 'client-109'),
  (INET_ATON('192.168.22.187'), X'8B0FA23BF940', 3600, NOW() + INTERVAL 22 MINUTE, 1, 'client-187'),
  (INET_ATON('192.168.22.117'), X'8934DE26BE11', 3600, NOW() + INTERVAL 37 MINUTE, 1, 'client-117'),
  (INET_ATON('192.168.22.170'), X'E5639FB15CC4', 3600, NOW() + INTERVAL 58 MINUTE, 1, NULL),
  (INET_ATON('192.168.22.113'), X'198A6D13A2A2', 3600, NOW() + INTERVAL 44 MINUTE, 1, NULL),
  (INET_ATON('192.168.22.152'), X'901243D580D3', 3600, NOW() + INTERVAL 10 MINUTE, 1, 'client-152'),
  (INET_ATON('192.168.22.199'), X'66283A3F0290', 3600, NOW() + INTERVAL 49 MINUTE, 1, NULL),
  (INET_ATON('192.168.22.145'), X'89F7EC899418', 3600, NOW() + INTERVAL 16 MINUTE, 1, NULL);


-- ------------------------------------------------------------------
-- dhcp-branch-3
-- ------------------------------------------------------------------
CREATE DATABASE kea_branch3 CHARACTER SET utf8mb4;
CREATE TABLE kea_branch3.hosts (
  host_id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dhcp_identifier      VARBINARY(255) NOT NULL,
  dhcp_identifier_type TINYINT        NOT NULL DEFAULT 0,
  dhcp4_subnet_id      INT UNSIGNED   NULL,
  ipv4_address         INT UNSIGNED   NULL,
  hostname             VARCHAR(255)   NULL,
  UNIQUE KEY key_dhcp4_identifier_subnet_id (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id),
  UNIQUE KEY key_dhcp4_ipv4_address_subnet_id (ipv4_address, dhcp4_subnet_id)
);
CREATE TABLE kea_branch3.lease4 (
  address        INT UNSIGNED  NOT NULL PRIMARY KEY,
  hwaddr         VARBINARY(20) NULL,
  valid_lifetime INT UNSIGNED  NULL,
  expire         TIMESTAMP     NULL,
  subnet_id      INT UNSIGNED  NULL,
  hostname       VARCHAR(255)  NULL
);
-- Vereinigung aus festen Reservierungen (hosts) und aktiven Leases (lease4)
CREATE VIEW kea_branch3.view_hosts_vs_lease AS
  SELECT h.ipv4_address AS ipv4, h.host_id, h.dhcp_identifier AS mac,
         INET_NTOA(h.ipv4_address) AS ipv4_string, h.hostname, l.expire
    FROM kea_branch3.hosts h
    LEFT JOIN kea_branch3.lease4 l ON l.address = h.ipv4_address
  UNION ALL
  SELECT l.address AS ipv4, NULL AS host_id, l.hwaddr AS mac,
         INET_NTOA(l.address) AS ipv4_string, l.hostname, l.expire
    FROM kea_branch3.lease4 l
    LEFT JOIN kea_branch3.hosts h ON h.ipv4_address = l.address
   WHERE h.host_id IS NULL;
GRANT SELECT, INSERT, UPDATE, DELETE ON kea_branch3.* TO 'dhcpweb'@'%';

INSERT INTO kea_branch3.hosts (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id, ipv4_address, hostname) VALUES
  (X'6DC336DDC75D', 0, 1, INET_ATON('192.168.23.28'), 'kasse-branch3-101'),
  (X'35433A4A9740', 0, 1, INET_ATON('192.168.23.29'), 'pc-filiale-branch3-101'),
  (X'6203BD48F47D', 0, 1, INET_ATON('192.168.23.32'), 'kasse-branch3-102'),
  (X'35A0F20AB0E2', 0, 1, INET_ATON('192.168.23.98'), 'pc-filiale-branch3-102'),
  (X'9CE24CE9C466', 0, 1, INET_ATON('192.168.23.69'), 'scanner-branch3-101'),
  (X'5B9955A28867', 0, 1, INET_ATON('192.168.23.96'), 'pc-filiale-branch3-103'),
  (X'D15B3A07503E', 0, 1, INET_ATON('192.168.23.60'), 'kasse-branch3-103'),
  (X'BF8C2FEDE1A6', 0, 1, INET_ATON('192.168.23.92'), 'scanner-branch3-102'),
  (X'A5E9BFA2B7B0', 0, 1, INET_ATON('192.168.23.11'), 'kasse-branch3-104'),
  (X'92988A5D3F71', 0, 1, INET_ATON('192.168.23.16'), 'pc-filiale-branch3-104'),
  (X'7F90DE88E742', 0, 1, INET_ATON('192.168.23.33'), 'pc-filiale-branch3-105'),
  (X'E21A23D5D995', 0, 1, INET_ATON('192.168.23.90'), 'kasse-branch3-105'),
  (X'6C26BB6D1CFC', 0, 1, INET_ATON('192.168.23.49'), 'pc-filiale-branch3-106'),
  (X'C7B90699BEBD', 0, 1, INET_ATON('192.168.23.34'), 'pc-filiale-branch3-107'),
  (X'35FD4AA57000', 0, 1, INET_ATON('192.168.23.93'), 'scanner-branch3-103'),
  (X'47296BA4DE90', 0, 1, INET_ATON('192.168.23.26'), 'kasse-branch3-106'),
  (X'A0E3BA6DE1AD', 0, 1, INET_ATON('192.168.23.77'), 'scanner-branch3-104');

INSERT INTO kea_branch3.lease4 (address, hwaddr, valid_lifetime, expire, subnet_id, hostname) VALUES
  (INET_ATON('192.168.23.29'), X'35433A4A9740', 86400, NOW() + INTERVAL 20 HOUR, 1, 'pc-filiale-branch3-101'),
  (INET_ATON('192.168.23.32'), X'6203BD48F47D', 86400, NOW() + INTERVAL 18 HOUR, 1, 'kasse-branch3-102'),
  (INET_ATON('192.168.23.98'), X'35A0F20AB0E2', 86400, NOW() + INTERVAL 15 HOUR, 1, 'pc-filiale-branch3-102'),
  (INET_ATON('192.168.23.96'), X'5B9955A28867', 86400, NOW() + INTERVAL 20 HOUR, 1, 'pc-filiale-branch3-103'),
  (INET_ATON('192.168.23.92'), X'BF8C2FEDE1A6', 86400, NOW() + INTERVAL 20 HOUR, 1, 'scanner-branch3-102'),
  (INET_ATON('192.168.23.33'), X'7F90DE88E742', 86400, NOW() + INTERVAL 18 HOUR, 1, 'pc-filiale-branch3-105'),
  (INET_ATON('192.168.23.90'), X'E21A23D5D995', 86400, NOW() + INTERVAL 13 HOUR, 1, 'kasse-branch3-105'),
  (INET_ATON('192.168.23.34'), X'C7B90699BEBD', 86400, NOW() + INTERVAL 12 HOUR, 1, 'pc-filiale-branch3-107'),
  (INET_ATON('192.168.23.93'), X'35FD4AA57000', 86400, NOW() + INTERVAL 20 HOUR, 1, 'scanner-branch3-103'),
  (INET_ATON('192.168.23.26'), X'47296BA4DE90', 86400, NOW() + INTERVAL 1 HOUR, 1, 'kasse-branch3-106'),
  (INET_ATON('192.168.23.165'), X'92613C582BDC', 3600, NOW() + INTERVAL 6 MINUTE, 1, 'client-165'),
  (INET_ATON('192.168.23.148'), X'C303FA5EF28C', 3600, NOW() + INTERVAL 13 MINUTE, 1, NULL),
  (INET_ATON('192.168.23.128'), X'DD98DF92312A', 3600, NOW() + INTERVAL 9 MINUTE, 1, 'client-128'),
  (INET_ATON('192.168.23.160'), X'A42104A6F5D8', 3600, NOW() + INTERVAL 45 MINUTE, 1, 'client-160'),
  (INET_ATON('192.168.23.117'), X'A9D673A567C8', 3600, NOW() + INTERVAL 10 MINUTE, 1, NULL),
  (INET_ATON('192.168.23.139'), X'0D7A2B5C76F0', 3600, NOW() + INTERVAL 57 MINUTE, 1, 'client-139');


-- ------------------------------------------------------------------
-- dhcp-wh-north
-- ------------------------------------------------------------------
CREATE DATABASE kea_wh_north CHARACTER SET utf8mb4;
CREATE TABLE kea_wh_north.hosts (
  host_id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dhcp_identifier      VARBINARY(255) NOT NULL,
  dhcp_identifier_type TINYINT        NOT NULL DEFAULT 0,
  dhcp4_subnet_id      INT UNSIGNED   NULL,
  ipv4_address         INT UNSIGNED   NULL,
  hostname             VARCHAR(255)   NULL,
  UNIQUE KEY key_dhcp4_identifier_subnet_id (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id),
  UNIQUE KEY key_dhcp4_ipv4_address_subnet_id (ipv4_address, dhcp4_subnet_id)
);
CREATE TABLE kea_wh_north.lease4 (
  address        INT UNSIGNED  NOT NULL PRIMARY KEY,
  hwaddr         VARBINARY(20) NULL,
  valid_lifetime INT UNSIGNED  NULL,
  expire         TIMESTAMP     NULL,
  subnet_id      INT UNSIGNED  NULL,
  hostname       VARCHAR(255)  NULL
);
-- Vereinigung aus festen Reservierungen (hosts) und aktiven Leases (lease4)
CREATE VIEW kea_wh_north.view_hosts_vs_lease AS
  SELECT h.ipv4_address AS ipv4, h.host_id, h.dhcp_identifier AS mac,
         INET_NTOA(h.ipv4_address) AS ipv4_string, h.hostname, l.expire
    FROM kea_wh_north.hosts h
    LEFT JOIN kea_wh_north.lease4 l ON l.address = h.ipv4_address
  UNION ALL
  SELECT l.address AS ipv4, NULL AS host_id, l.hwaddr AS mac,
         INET_NTOA(l.address) AS ipv4_string, l.hostname, l.expire
    FROM kea_wh_north.lease4 l
    LEFT JOIN kea_wh_north.hosts h ON h.ipv4_address = l.address
   WHERE h.host_id IS NULL;
GRANT SELECT, INSERT, UPDATE, DELETE ON kea_wh_north.* TO 'dhcpweb'@'%';

INSERT INTO kea_wh_north.hosts (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id, ipv4_address, hostname) VALUES
  (X'FC6E5E35E93D', 0, 1, INET_ATON('192.168.31.46'), 'pack-whnorth-101'),
  (X'6CA15F13A7FF', 0, 1, INET_ATON('192.168.31.54'), 'stapler-tab-whnorth-101'),
  (X'79CDBBC7725A', 0, 1, INET_ATON('192.168.31.68'), 'scanner-whnorth-101'),
  (X'1BAE386A709B', 0, 1, INET_ATON('192.168.31.94'), 'etikett-whnorth-101'),
  (X'7DF76B6EBA76', 0, 1, INET_ATON('192.168.31.77'), 'pack-whnorth-102'),
  (X'D95A9AE2BF1C', 0, 1, INET_ATON('192.168.31.39'), 'stapler-tab-whnorth-102'),
  (X'FA095A89D6FD', 0, 1, INET_ATON('192.168.31.35'), 'stapler-tab-whnorth-103'),
  (X'B1CFF75B3AD6', 0, 1, INET_ATON('192.168.31.83'), 'stapler-tab-whnorth-104'),
  (X'37B24B98F44D', 0, 1, INET_ATON('192.168.31.48'), 'etikett-whnorth-102'),
  (X'BFFC15B1672F', 0, 1, INET_ATON('192.168.31.53'), 'stapler-tab-whnorth-105'),
  (X'93A5D29505D8', 0, 1, INET_ATON('192.168.31.85'), 'etikett-whnorth-103'),
  (X'D8F5BD5C7F97', 0, 1, INET_ATON('192.168.31.27'), 'etikett-whnorth-104'),
  (X'38A552A3F858', 0, 1, INET_ATON('192.168.31.84'), 'stapler-tab-whnorth-106'),
  (X'D1BB361CF667', 0, 1, INET_ATON('192.168.31.78'), 'pack-whnorth-103'),
  (X'3D333CC6A1CB', 0, 1, INET_ATON('192.168.31.56'), 'pack-whnorth-104'),
  (X'A075853C6C38', 0, 1, INET_ATON('192.168.31.76'), 'etikett-whnorth-105'),
  (X'86BD5F876672', 0, 1, INET_ATON('192.168.31.55'), 'pack-whnorth-105'),
  (X'AF3632452A73', 0, 1, INET_ATON('192.168.31.50'), 'etikett-whnorth-106'),
  (X'3AA7485415FB', 0, 1, INET_ATON('192.168.31.95'), 'etikett-whnorth-107'),
  (X'BEE1DBDADC83', 0, 1, INET_ATON('192.168.31.36'), 'pack-whnorth-106'),
  (X'4E171057DC00', 0, 1, INET_ATON('192.168.31.67'), 'stapler-tab-whnorth-107'),
  (X'BE8316B7673C', 0, 1, INET_ATON('192.168.31.17'), 'pack-whnorth-107'),
  (X'DB934C3BAC52', 0, 1, INET_ATON('192.168.31.65'), 'stapler-tab-whnorth-108'),
  (X'4630032AC8E9', 0, 1, INET_ATON('192.168.31.49'), 'scanner-whnorth-102'),
  (X'F28369B73186', 0, 2, INET_ATON('192.168.32.75'), 'etikett-whnorth-201'),
  (X'F467AC1D7A18', 0, 2, INET_ATON('192.168.32.10'), 'stapler-tab-whnorth-201'),
  (X'C55CA3325BE7', 0, 2, INET_ATON('192.168.32.73'), 'pack-whnorth-201'),
  (X'C1DC14BAC9BA', 0, 2, INET_ATON('192.168.32.18'), 'etikett-whnorth-202'),
  (X'8B704674640F', 0, 2, INET_ATON('192.168.32.56'), 'stapler-tab-whnorth-202'),
  (X'CDF4F4C1DD66', 0, 2, INET_ATON('192.168.32.96'), 'scanner-whnorth-201'),
  (X'0B633146CA3B', 0, 2, INET_ATON('192.168.32.20'), 'pack-whnorth-202'),
  (X'9641D8DE4A50', 0, 2, INET_ATON('192.168.32.63'), 'pack-whnorth-203'),
  (X'FEA1E20E8209', 0, 2, INET_ATON('192.168.32.95'), 'stapler-tab-whnorth-203'),
  (X'C56D3E90652B', 0, 2, INET_ATON('192.168.32.52'), 'etikett-whnorth-203'),
  (X'71AA752FAA9B', 0, 2, INET_ATON('192.168.32.81'), 'pack-whnorth-204'),
  (X'CB00987A4A8E', 0, 2, INET_ATON('192.168.32.60'), 'pack-whnorth-205'),
  (X'80B068944FB0', 0, 2, INET_ATON('192.168.32.65'), 'scanner-whnorth-202'),
  (X'3BE8DA801CCA', 0, 2, INET_ATON('192.168.32.69'), 'pack-whnorth-206'),
  (X'E6689FB22D36', 0, 2, INET_ATON('192.168.32.53'), 'pack-whnorth-207'),
  (X'79803F3E0C58', 0, 2, INET_ATON('192.168.32.87'), 'etikett-whnorth-204'),
  (X'5672A7183AA2', 0, 2, INET_ATON('192.168.32.13'), 'etikett-whnorth-205'),
  (X'D0AB940AF9E2', 0, 2, INET_ATON('192.168.32.51'), 'scanner-whnorth-203'),
  (X'56F7003D57BD', 0, 2, INET_ATON('192.168.32.49'), 'stapler-tab-whnorth-204'),
  (X'8EC365EBC0F2', 0, 2, INET_ATON('192.168.32.71'), 'stapler-tab-whnorth-205'),
  (X'A8F5FDE705F1', 0, 2, INET_ATON('192.168.32.91'), 'scanner-whnorth-204');

INSERT INTO kea_wh_north.lease4 (address, hwaddr, valid_lifetime, expire, subnet_id, hostname) VALUES
  (INET_ATON('192.168.31.54'), X'6CA15F13A7FF', 86400, NOW() + INTERVAL 22 HOUR, 1, 'stapler-tab-whnorth-101'),
  (INET_ATON('192.168.31.68'), X'79CDBBC7725A', 86400, NOW() + INTERVAL 12 HOUR, 1, 'scanner-whnorth-101'),
  (INET_ATON('192.168.31.94'), X'1BAE386A709B', 86400, NOW() + INTERVAL 19 HOUR, 1, 'etikett-whnorth-101'),
  (INET_ATON('192.168.31.77'), X'7DF76B6EBA76', 86400, NOW() + INTERVAL 17 HOUR, 1, 'pack-whnorth-102'),
  (INET_ATON('192.168.31.39'), X'D95A9AE2BF1C', 86400, NOW() + INTERVAL 18 HOUR, 1, 'stapler-tab-whnorth-102'),
  (INET_ATON('192.168.31.35'), X'FA095A89D6FD', 86400, NOW() + INTERVAL 17 HOUR, 1, 'stapler-tab-whnorth-103'),
  (INET_ATON('192.168.31.83'), X'B1CFF75B3AD6', 86400, NOW() + INTERVAL 5 HOUR, 1, 'stapler-tab-whnorth-104'),
  (INET_ATON('192.168.31.84'), X'38A552A3F858', 86400, NOW() + INTERVAL 15 HOUR, 1, 'stapler-tab-whnorth-106'),
  (INET_ATON('192.168.31.78'), X'D1BB361CF667', 86400, NOW() + INTERVAL 22 HOUR, 1, 'pack-whnorth-103'),
  (INET_ATON('192.168.31.56'), X'3D333CC6A1CB', 86400, NOW() + INTERVAL 16 HOUR, 1, 'pack-whnorth-104'),
  (INET_ATON('192.168.31.76'), X'A075853C6C38', 86400, NOW() + INTERVAL 14 HOUR, 1, 'etikett-whnorth-105'),
  (INET_ATON('192.168.31.55'), X'86BD5F876672', 86400, NOW() + INTERVAL 9 HOUR, 1, 'pack-whnorth-105'),
  (INET_ATON('192.168.31.95'), X'3AA7485415FB', 86400, NOW() + INTERVAL 17 HOUR, 1, 'etikett-whnorth-107'),
  (INET_ATON('192.168.31.36'), X'BEE1DBDADC83', 86400, NOW() + INTERVAL 9 HOUR, 1, 'pack-whnorth-106'),
  (INET_ATON('192.168.31.67'), X'4E171057DC00', 86400, NOW() + INTERVAL 5 HOUR, 1, 'stapler-tab-whnorth-107'),
  (INET_ATON('192.168.31.17'), X'BE8316B7673C', 86400, NOW() + INTERVAL 3 HOUR, 1, 'pack-whnorth-107'),
  (INET_ATON('192.168.31.65'), X'DB934C3BAC52', 86400, NOW() + INTERVAL 3 HOUR, 1, 'stapler-tab-whnorth-108'),
  (INET_ATON('192.168.31.49'), X'4630032AC8E9', 86400, NOW() + INTERVAL 22 HOUR, 1, 'scanner-whnorth-102'),
  (INET_ATON('192.168.31.133'), X'A7B934166CC6', 3600, NOW() + INTERVAL 5 MINUTE, 1, 'client-133'),
  (INET_ATON('192.168.31.122'), X'E3A772E1E779', 3600, NOW() + INTERVAL 56 MINUTE, 1, NULL),
  (INET_ATON('192.168.31.189'), X'6E7550D4C831', 3600, NOW() + INTERVAL 30 MINUTE, 1, NULL),
  (INET_ATON('192.168.31.100'), X'3A7C94310CCF', 3600, NOW() + INTERVAL 6 MINUTE, 1, 'client-100'),
  (INET_ATON('192.168.31.108'), X'7264E887C36B', 3600, NOW() + INTERVAL 38 MINUTE, 1, 'client-108'),
  (INET_ATON('192.168.31.136'), X'9D205BE73391', 3600, NOW() + INTERVAL 42 MINUTE, 1, 'client-136'),
  (INET_ATON('192.168.31.187'), X'4BE0409D5673', 3600, NOW() + INTERVAL 28 MINUTE, 1, 'client-187'),
  (INET_ATON('192.168.31.153'), X'973E25FF22F5', 3600, NOW() + INTERVAL 56 MINUTE, 1, NULL),
  (INET_ATON('192.168.31.121'), X'D40A050BF202', 3600, NOW() + INTERVAL 8 MINUTE, 1, 'client-121'),
  (INET_ATON('192.168.31.104'), X'F50618B0979C', 3600, NOW() + INTERVAL 57 MINUTE, 1, 'client-104'),
  (INET_ATON('192.168.31.143'), X'999C439E2DCF', 3600, NOW() + INTERVAL 46 MINUTE, 1, NULL),
  (INET_ATON('192.168.31.166'), X'62792A51C847', 3600, NOW() + INTERVAL 45 MINUTE, 1, NULL),
  (INET_ATON('192.168.32.73'), X'C55CA3325BE7', 86400, NOW() + INTERVAL 14 HOUR, 2, 'pack-whnorth-201'),
  (INET_ATON('192.168.32.96'), X'CDF4F4C1DD66', 86400, NOW() + INTERVAL 2 HOUR, 2, 'scanner-whnorth-201'),
  (INET_ATON('192.168.32.20'), X'0B633146CA3B', 86400, NOW() + INTERVAL 20 HOUR, 2, 'pack-whnorth-202'),
  (INET_ATON('192.168.32.63'), X'9641D8DE4A50', 86400, NOW() + INTERVAL 21 HOUR, 2, 'pack-whnorth-203'),
  (INET_ATON('192.168.32.95'), X'FEA1E20E8209', 86400, NOW() + INTERVAL 11 HOUR, 2, 'stapler-tab-whnorth-203'),
  (INET_ATON('192.168.32.52'), X'C56D3E90652B', 86400, NOW() + INTERVAL 13 HOUR, 2, 'etikett-whnorth-203'),
  (INET_ATON('192.168.32.69'), X'3BE8DA801CCA', 86400, NOW() + INTERVAL 10 HOUR, 2, 'pack-whnorth-206'),
  (INET_ATON('192.168.32.53'), X'E6689FB22D36', 86400, NOW() + INTERVAL 13 HOUR, 2, 'pack-whnorth-207'),
  (INET_ATON('192.168.32.71'), X'8EC365EBC0F2', 86400, NOW() + INTERVAL 12 HOUR, 2, 'stapler-tab-whnorth-205'),
  (INET_ATON('192.168.32.91'), X'A8F5FDE705F1', 86400, NOW() + INTERVAL 10 HOUR, 2, 'scanner-whnorth-204'),
  (INET_ATON('192.168.32.129'), X'A028B90271AA', 3600, NOW() + INTERVAL 5 MINUTE, 2, 'client-129'),
  (INET_ATON('192.168.32.168'), X'1BC25436E7B2', 3600, NOW() + INTERVAL 52 MINUTE, 2, 'client-168'),
  (INET_ATON('192.168.32.114'), X'04EBDE29372E', 3600, NOW() + INTERVAL 47 MINUTE, 2, NULL),
  (INET_ATON('192.168.32.184'), X'358F2AAA0E6B', 3600, NOW() + INTERVAL 8 MINUTE, 2, 'client-184'),
  (INET_ATON('192.168.32.122'), X'133F6DA7E39B', 3600, NOW() + INTERVAL 54 MINUTE, 2, NULL),
  (INET_ATON('192.168.32.194'), X'0762076FDE41', 3600, NOW() + INTERVAL 49 MINUTE, 2, 'client-194'),
  (INET_ATON('192.168.32.133'), X'E3D2F1459B90', 3600, NOW() + INTERVAL 9 MINUTE, 2, NULL);


-- ------------------------------------------------------------------
-- dhcp-wh-south
-- ------------------------------------------------------------------
CREATE DATABASE kea_wh_south CHARACTER SET utf8mb4;
CREATE TABLE kea_wh_south.hosts (
  host_id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dhcp_identifier      VARBINARY(255) NOT NULL,
  dhcp_identifier_type TINYINT        NOT NULL DEFAULT 0,
  dhcp4_subnet_id      INT UNSIGNED   NULL,
  ipv4_address         INT UNSIGNED   NULL,
  hostname             VARCHAR(255)   NULL,
  UNIQUE KEY key_dhcp4_identifier_subnet_id (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id),
  UNIQUE KEY key_dhcp4_ipv4_address_subnet_id (ipv4_address, dhcp4_subnet_id)
);
CREATE TABLE kea_wh_south.lease4 (
  address        INT UNSIGNED  NOT NULL PRIMARY KEY,
  hwaddr         VARBINARY(20) NULL,
  valid_lifetime INT UNSIGNED  NULL,
  expire         TIMESTAMP     NULL,
  subnet_id      INT UNSIGNED  NULL,
  hostname       VARCHAR(255)  NULL
);
-- Vereinigung aus festen Reservierungen (hosts) und aktiven Leases (lease4)
CREATE VIEW kea_wh_south.view_hosts_vs_lease AS
  SELECT h.ipv4_address AS ipv4, h.host_id, h.dhcp_identifier AS mac,
         INET_NTOA(h.ipv4_address) AS ipv4_string, h.hostname, l.expire
    FROM kea_wh_south.hosts h
    LEFT JOIN kea_wh_south.lease4 l ON l.address = h.ipv4_address
  UNION ALL
  SELECT l.address AS ipv4, NULL AS host_id, l.hwaddr AS mac,
         INET_NTOA(l.address) AS ipv4_string, l.hostname, l.expire
    FROM kea_wh_south.lease4 l
    LEFT JOIN kea_wh_south.hosts h ON h.ipv4_address = l.address
   WHERE h.host_id IS NULL;
GRANT SELECT, INSERT, UPDATE, DELETE ON kea_wh_south.* TO 'dhcpweb'@'%';

INSERT INTO kea_wh_south.hosts (dhcp_identifier, dhcp_identifier_type, dhcp4_subnet_id, ipv4_address, hostname) VALUES
  (X'E9CFDC6E33B3', 0, 1, INET_ATON('192.168.41.79'), 'etikett-whsouth-101'),
  (X'1CEA80FDFB62', 0, 1, INET_ATON('192.168.41.52'), 'pack-whsouth-101'),
  (X'2C25F8E2CA54', 0, 1, INET_ATON('192.168.41.66'), 'pack-whsouth-102'),
  (X'4486005B6679', 0, 1, INET_ATON('192.168.41.59'), 'etikett-whsouth-102'),
  (X'94BC623300A6', 0, 1, INET_ATON('192.168.41.40'), 'scanner-whsouth-101'),
  (X'16A3965BEBFE', 0, 1, INET_ATON('192.168.41.76'), 'etikett-whsouth-103'),
  (X'AF7B206712BA', 0, 1, INET_ATON('192.168.41.99'), 'pack-whsouth-103'),
  (X'B1035B13F250', 0, 1, INET_ATON('192.168.41.78'), 'scanner-whsouth-102'),
  (X'7AF31F0575A3', 0, 1, INET_ATON('192.168.41.50'), 'pack-whsouth-104'),
  (X'7FB2B2C04CE8', 0, 1, INET_ATON('192.168.41.47'), 'etikett-whsouth-104'),
  (X'1DEDCE0B2988', 0, 1, INET_ATON('192.168.41.53'), 'pack-whsouth-105'),
  (X'045C30D016CA', 0, 1, INET_ATON('192.168.41.54'), 'scanner-whsouth-103'),
  (X'7F27DE1587BC', 0, 1, INET_ATON('192.168.41.31'), 'pack-whsouth-106'),
  (X'D30A77B677C4', 0, 1, INET_ATON('192.168.41.57'), 'pack-whsouth-107'),
  (X'5174BA007D50', 0, 1, INET_ATON('192.168.41.19'), 'pack-whsouth-108'),
  (X'F2E254CF82C3', 0, 1, INET_ATON('192.168.41.33'), 'scanner-whsouth-104'),
  (X'2F69C1366BB9', 0, 1, INET_ATON('192.168.41.48'), 'pack-whsouth-109');

INSERT INTO kea_wh_south.lease4 (address, hwaddr, valid_lifetime, expire, subnet_id, hostname) VALUES
  (INET_ATON('192.168.41.79'), X'E9CFDC6E33B3', 86400, NOW() + INTERVAL 12 HOUR, 1, 'etikett-whsouth-101'),
  (INET_ATON('192.168.41.66'), X'2C25F8E2CA54', 86400, NOW() + INTERVAL 9 HOUR, 1, 'pack-whsouth-102'),
  (INET_ATON('192.168.41.59'), X'4486005B6679', 86400, NOW() + INTERVAL 19 HOUR, 1, 'etikett-whsouth-102'),
  (INET_ATON('192.168.41.40'), X'94BC623300A6', 86400, NOW() + INTERVAL 16 HOUR, 1, 'scanner-whsouth-101'),
  (INET_ATON('192.168.41.76'), X'16A3965BEBFE', 86400, NOW() + INTERVAL 17 HOUR, 1, 'etikett-whsouth-103'),
  (INET_ATON('192.168.41.78'), X'B1035B13F250', 86400, NOW() + INTERVAL 6 HOUR, 1, 'scanner-whsouth-102'),
  (INET_ATON('192.168.41.50'), X'7AF31F0575A3', 86400, NOW() + INTERVAL 10 HOUR, 1, 'pack-whsouth-104'),
  (INET_ATON('192.168.41.47'), X'7FB2B2C04CE8', 86400, NOW() + INTERVAL 23 HOUR, 1, 'etikett-whsouth-104'),
  (INET_ATON('192.168.41.53'), X'1DEDCE0B2988', 86400, NOW() + INTERVAL 12 HOUR, 1, 'pack-whsouth-105'),
  (INET_ATON('192.168.41.31'), X'7F27DE1587BC', 86400, NOW() + INTERVAL 22 HOUR, 1, 'pack-whsouth-106'),
  (INET_ATON('192.168.41.57'), X'D30A77B677C4', 86400, NOW() + INTERVAL 12 HOUR, 1, 'pack-whsouth-107'),
  (INET_ATON('192.168.41.19'), X'5174BA007D50', 86400, NOW() + INTERVAL 7 HOUR, 1, 'pack-whsouth-108'),
  (INET_ATON('192.168.41.133'), X'B02692A48E63', 3600, NOW() + INTERVAL 17 MINUTE, 1, 'client-133'),
  (INET_ATON('192.168.41.138'), X'CB6D6E77BF86', 3600, NOW() + INTERVAL 33 MINUTE, 1, NULL),
  (INET_ATON('192.168.41.189'), X'3C3809D3109F', 3600, NOW() + INTERVAL 24 MINUTE, 1, 'client-189'),
  (INET_ATON('192.168.41.184'), X'40438358F2C5', 3600, NOW() + INTERVAL 21 MINUTE, 1, 'client-184'),
  (INET_ATON('192.168.41.182'), X'52F52A63B506', 3600, NOW() + INTERVAL 41 MINUTE, 1, 'client-182'),
  (INET_ATON('192.168.41.148'), X'1ED7DD3BC8A1', 3600, NOW() + INTERVAL 31 MINUTE, 1, 'client-148'),
  (INET_ATON('192.168.41.171'), X'B5CD27ED6324', 3600, NOW() + INTERVAL 48 MINUTE, 1, NULL),
  (INET_ATON('192.168.41.199'), X'3A872278B28E', 3600, NOW() + INTERVAL 53 MINUTE, 1, 'client-199'),
  (INET_ATON('192.168.41.155'), X'7EA5D0192600', 3600, NOW() + INTERVAL 14 MINUTE, 1, NULL),
  (INET_ATON('192.168.41.119'), X'733666B5562C', 3600, NOW() + INTERVAL 15 MINUTE, 1, NULL);

FLUSH PRIVILEGES;
