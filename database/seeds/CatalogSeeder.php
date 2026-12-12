<?php

declare(strict_types=1);

namespace Database\Seeds;

use PDO;

final class CatalogSeeder
{
    public static function run(PDO $pdo): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $vendors = [
            ['canonical', 'Canonical Ltd.', 'GB', 'Europe', 'https://ubuntu.com', 'https://ubuntu.com/security/notices'],
            ['debian', 'Debian Project', 'US', 'Global', 'https://www.debian.org', 'https://security-tracker.debian.org'],
            ['redhat', 'Red Hat, Inc.', 'US', 'North America', 'https://www.redhat.com', 'https://access.redhat.com/security/'],
            ['almalinux', 'AlmaLinux OS Foundation', 'US', 'North America', 'https://almalinux.org', 'https://errata.almalinux.org'],
            ['rocky', 'Rocky Enterprise Software Foundation', 'US', 'North America', 'https://rockylinux.org', 'https://errata.rockylinux.org'],
            ['oracle', 'Oracle Corporation', 'US', 'North America', 'https://www.oracle.com', 'https://linux.oracle.com/errata/'],
            ['suse', 'SUSE LLC', 'DE', 'Europe', 'https://www.suse.com', 'https://www.suse.com/security/'],
            ['aws', 'Amazon Web Services', 'US', 'North America', 'https://aws.amazon.com/linux/', 'https://alas.aws.amazon.com'],
            ['fedora', 'Fedora Project', 'US', 'Global', 'https://fedoraproject.org', 'https://bodhi.fedoraproject.org'],
            ['freebsd', 'The FreeBSD Project', 'US', 'Global', 'https://www.freebsd.org', 'https://www.freebsd.org/security/'],
            ['openbsd', 'The OpenBSD Project', 'CA', 'North America', 'https://www.openbsd.org', 'https://www.openbsd.org/errata.html'],
            ['netbsd', 'The NetBSD Foundation', 'US', 'Global', 'https://www.netbsd.org', 'https://www.netbsd.org/support/security/'],
            ['ibm', 'IBM Corporation', 'US', 'North America', 'https://www.ibm.com', 'https://www.ibm.com/support/pages/security-bulletins'],
            ['microsoft', 'Microsoft Corporation', 'US', 'North America', 'https://www.microsoft.com', 'https://msrc.microsoft.com/update-guide'],
            ['alpine', 'Alpine Linux', null, 'Global', 'https://www.alpinelinux.org', 'https://secdb.alpinelinux.org/'],
            ['google', 'Google LLC', 'US', 'North America', 'https://cloud.google.com', 'https://cloud.google.com/compute/docs/security-bulletins'],
            ['flatcar', 'Flatcar Project', null, 'Global', 'https://www.flatcar.org', 'https://www.flatcar.org/security/'],
            ['proxmox', 'Proxmox Server Solutions GmbH', 'AT', 'Europe', 'https://www.proxmox.com', 'https://www.proxmox.com/en/services/support-services/support'],
            ['broadcom', 'Broadcom (VMware)', 'US', 'North America', 'https://www.vmware.com', 'https://support.broadcom.com/web/ecx/security-advisory'],
        ];

        $vendorIds = [];
        $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $insVendor = $driver === 'mysql'
            ? $pdo->prepare('INSERT IGNORE INTO vendors (slug, name, country_code, region, website_url, security_url, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
            : $pdo->prepare('INSERT OR IGNORE INTO vendors (slug, name, country_code, region, website_url, security_url, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($vendors as $v) {
            $insVendor->execute([$v[0], $v[1], $v[2], $v[3], $v[4], $v[5], $now]);
        }
        $rows = $pdo->query('SELECT id, slug FROM vendors')->fetchAll();
        foreach ($rows as $r) {
            $vendorIds[$r['slug']] = (int) $r['id'];
        }

        $products = [
            // Linux
            ['ubuntu-server', 'canonical', 'Ubuntu Server', 'linux', 0, 'https://ubuntu.com/about/release-cycle', 'https://ubuntu.com/security/notices', 'apt', 'sudo apt-get update && sudo apt-get install --only-upgrade <package>'],
            ['debian', 'debian', 'Debian GNU/Linux', 'linux', 0, 'https://www.debian.org/releases/', 'https://security-tracker.debian.org/tracker/', 'apt', 'sudo apt-get update && sudo apt-get upgrade'],
            ['rhel', 'redhat', 'Red Hat Enterprise Linux', 'linux', 0, 'https://access.redhat.com/support/policy/updates/errata', 'https://access.redhat.com/security/security-updates/', 'dnf', 'sudo dnf update --security'],
            ['almalinux', 'almalinux', 'AlmaLinux OS', 'linux', 0, 'https://wiki.almalinux.org/release-notes/', 'https://errata.almalinux.org/', 'dnf', 'sudo dnf update --security'],
            ['rocky-linux', 'rocky', 'Rocky Linux', 'linux', 0, 'https://wiki.rockylinux.org/rocky/version/', 'https://errata.rockylinux.org/', 'dnf', 'sudo dnf update --security'],
            ['oracle-linux', 'oracle', 'Oracle Linux', 'linux', 0, 'https://www.oracle.com/a/ocom/docs/elsp-lifetime-069338.pdf', 'https://linux.oracle.com/errata/', 'dnf', 'sudo dnf update --security'],
            ['sles', 'suse', 'SUSE Linux Enterprise Server', 'linux', 0, 'https://www.suse.com/lifecycle/', 'https://www.suse.com/security/cve/', 'zypper', 'sudo zypper patch --category security'],
            ['opensuse-leap', 'suse', 'openSUSE Leap', 'linux', 0, 'https://en.opensuse.org/Lifetime', 'https://lists.opensuse.org/archives/list/security-announce@lists.opensuse.org/', 'zypper', 'sudo zypper patch --category security'],
            ['amazon-linux', 'aws', 'Amazon Linux', 'linux', 0, 'https://aws.amazon.com/amazon-linux-2023/faqs/', 'https://alas.aws.amazon.com/', 'dnf', 'sudo dnf update --security'],
            ['fedora-server', 'fedora', 'Fedora Server', 'linux', 0, 'https://docs.fedoraproject.org/en-US/releases/lifecycle/', 'https://bodhi.fedoraproject.org/updates/?type=security', 'dnf', 'sudo dnf upgrade --security'],
            ['centos-stream', 'redhat', 'CentOS Stream', 'linux', 0, 'https://www.centos.org/cl-vs-cs/', 'https://access.redhat.com/security/', 'dnf', 'sudo dnf upgrade'],
            // Certified UNIX
            ['ibm-aix', 'ibm', 'IBM AIX', 'unix', 1, 'https://www.ibm.com/support/pages/aix-support-lifecycle-information', 'https://www.ibm.com/support/pages/security-bulletins', 'emgr / installp', 'emgr -P && installp -acXYgd <fix_dir> all'],
            ['oracle-solaris', 'oracle', 'Oracle Solaris', 'unix', 1, 'https://www.oracle.com/us/support/library/lifetime-support-hardware-301321.pdf', 'https://www.oracle.com/security-alerts/', 'pkg', 'sudo pkg update --accept'],
            ['ibm-i', 'ibm', 'IBM i', 'unix', 1, 'https://www.ibm.com/support/pages/ibm-i-release-life-cycle', 'https://www.ibm.com/support/pages/security-bulletins', 'PTF', 'SNDPTFORD / INSPTF'],
            // Unix-like (BSD)
            ['freebsd', 'freebsd', 'FreeBSD', 'unix_like', 0, 'https://www.freebsd.org/security/', 'https://www.freebsd.org/security/advisories/', 'freebsd-update / pkg', 'sudo freebsd-update fetch install && sudo pkg upgrade'],
            ['openbsd', 'openbsd', 'OpenBSD', 'unix_like', 0, 'https://www.openbsd.org/faq/faq5.html', 'https://www.openbsd.org/errata.html', 'syspatch', 'doas syspatch && doas pkg_add -u'],
            ['netbsd', 'netbsd', 'NetBSD', 'unix_like', 0, 'https://www.netbsd.org/releases/', 'https://www.netbsd.org/support/security/advisory.html', 'pkgin', 'sudo pkgin update && sudo pkgin upgrade'],
            // Windows Server
            ['windows-server', 'microsoft', 'Microsoft Windows Server', 'windows', 0, 'https://learn.microsoft.com/en-us/lifecycle/products/?products=windows-server', 'https://msrc.microsoft.com/update-guide', 'Windows Update / PSWindowsUpdate', 'Install-WindowsUpdate -KBArticleID <KB> -AcceptAll'],
            ['windows-11', 'microsoft', 'Microsoft Windows 11', 'windows', 0, 'https://learn.microsoft.com/en-us/windows/release-health/windows11-release-information', 'https://support.microsoft.com/en-us/topic/windows-11-update-history', 'Windows Update / PSWindowsUpdate', 'Install-WindowsUpdate -KBArticleID <KB> -AcceptAll'],
            ['alpine-linux', 'alpine', 'Alpine Linux', 'linux', 0, 'https://www.alpinelinux.org/releases/', 'https://secdb.alpinelinux.org/', 'apk', 'sudo apk update && sudo apk upgrade'],
            ['azure-linux', 'microsoft', 'Microsoft Azure Linux', 'linux', 0, 'https://learn.microsoft.com/en-us/azure/azure-linux/release-cadence-lifecycle', 'https://learn.microsoft.com/en-us/azure/azure-linux/manage-common-vulnerabilities-exposures', 'dnf', 'sudo dnf update'],
            ['container-optimized-os', 'google', 'Google Container-Optimized OS', 'linux', 0, 'https://docs.cloud.google.com/container-optimized-os/docs/concepts/versioning', 'https://cloud.google.com/compute/docs/security-bulletins', 'Image-based updates', 'Upgrade to a current COS image using the supported Google Cloud update workflow.'],
            ['bottlerocket', 'aws', 'Bottlerocket', 'linux', 0, 'https://github.com/bottlerocket-os/bottlerocket/releases', 'https://github.com/bottlerocket-os/bottlerocket/releases', 'Image-based updates', 'Apply updates through the Bottlerocket API or supported orchestrator.'],
            ['flatcar-linux', 'flatcar', 'Flatcar Container Linux', 'linux', 0, 'https://www.flatcar.org/releases/', 'https://www.flatcar.org/releases/', 'update_engine', 'Use the Flatcar update engine and follow the release channel reboot guidance.'],
            // Secondary: Virtualization & Containers
            ['proxmox-ve', 'proxmox', 'Proxmox Virtual Environment', 'virtualization', 0, 'https://pve.proxmox.com/wiki/FAQ', 'https://forum.proxmox.com/forums/announcements.7/', 'apt', 'apt update && apt full-upgrade'],
            ['vmware-esxi', 'broadcom', 'VMware ESXi', 'virtualization', 0, 'https://lifecycle.vmware.com/', 'https://support.broadcom.com/web/ecx/security-advisory', 'esxcli', 'esxcli software profile update -d <depot> -p <profile>'],
        ];

        $insProd = $driver === 'mysql'
            ? $pdo->prepare('INSERT IGNORE INTO products (vendor_id, slug, official_name, family, is_certified_unix, lifecycle_url, primary_source_url, package_manager, update_command_template, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            : $pdo->prepare('INSERT OR IGNORE INTO products (vendor_id, slug, official_name, family, is_certified_unix, lifecycle_url, primary_source_url, package_manager, update_command_template, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

        foreach ($products as $p) {
            $insProd->execute([$vendorIds[$p[1]], $p[0], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7], $p[8], $now]);
        }

        $productIds = [];
        foreach ($pdo->query('SELECT id, slug FROM products')->fetchAll() as $r) {
            $productIds[$r['slug']] = (int) $r['id'];
        }

        $releases = [
            ['ubuntu-server', 'ubuntu-24-04', '24.04 LTS', 'Noble Numbat', 'Server LTS', 'amd64, arm64', '2024-04-25', '2029-05-31', '2034-04-25', 'supported', 'https://ubuntu.com/about/release-cycle', 'Canonical Ubuntu Release Cycle'],
            ['ubuntu-server', 'ubuntu-22-04', '22.04 LTS', 'Jammy Jellyfish', 'Server LTS', 'amd64, arm64', '2022-04-21', '2027-06-01', '2032-04-21', 'supported', 'https://ubuntu.com/about/release-cycle', 'Canonical Ubuntu Release Cycle'],
            ['ubuntu-server', 'ubuntu-20-04', '20.04 LTS', 'Focal Fossa', 'Server LTS', 'amd64, arm64', '2020-04-23', '2025-05-31', '2030-04-23', 'limited_maintenance', 'https://ubuntu.com/about/release-cycle', 'Canonical Ubuntu Release Cycle (ESM)'],
            ['debian', 'debian-12', '12', 'Bookworm', 'Stable', 'amd64, arm64', '2023-06-10', '2026-06-10', '2028-06-30', 'supported', 'https://wiki.debian.org/DebianReleases', 'Debian Releases Wiki'],
            ['debian', 'debian-11', '11', 'Bullseye', 'Oldstable / LTS', 'amd64, arm64', '2021-08-14', '2024-08-14', '2026-08-31', 'limited_maintenance', 'https://wiki.debian.org/LTS', 'Debian LTS Team'],
            ['debian', 'debian-10', '10', 'Buster', 'Archived', 'amd64, arm64', '2019-07-06', '2022-09-10', '2024-06-30', 'eol', 'https://wiki.debian.org/LTS', 'Debian LTS Team'],
            ['rhel', 'rhel-9', '9', null, 'Enterprise Server', 'x86_64, aarch64', '2022-05-18', '2027-05-31', '2032-05-31', 'supported', 'https://access.redhat.com/support/policy/updates/errata', 'Red Hat Enterprise Linux Life Cycle'],
            ['rhel', 'rhel-8', '8', null, 'Enterprise Server', 'x86_64, aarch64', '2019-05-07', '2024-05-31', '2029-05-31', 'limited_maintenance', 'https://access.redhat.com/support/policy/updates/errata', 'Red Hat Enterprise Linux Life Cycle'],
            ['almalinux', 'almalinux-9', '9', null, 'Server', 'x86_64, aarch64', '2022-05-26', '2027-05-31', '2032-05-31', 'supported', 'https://wiki.almalinux.org/release-notes/', 'AlmaLinux OS Foundation'],
            ['rocky-linux', 'rocky-9', '9', null, 'Server', 'x86_64, aarch64', '2022-07-14', '2027-05-31', '2032-05-31', 'supported', 'https://wiki.rockylinux.org/rocky/version/', 'Rocky Enterprise Software Foundation'],
            ['oracle-linux', 'oracle-linux-9', '9', null, 'Server', 'x86_64, aarch64', '2022-06-30', '2027-06-30', '2032-06-30', 'supported', 'https://www.oracle.com/a/ocom/docs/elsp-lifetime-069338.pdf', 'Oracle Linux Lifetime Support'],
            ['sles', 'sles-15-sp6', '15 SP6', null, 'Enterprise Server', 'x86_64, aarch64', '2024-06-25', '2028-07-31', '2031-07-31', 'supported', 'https://www.suse.com/lifecycle/', 'SUSE Product Support Lifecycle'],
            ['amazon-linux', 'al2023', '2023', null, 'Server', 'x86_64, aarch64', '2023-03-15', '2028-03-15', null, 'supported', 'https://aws.amazon.com/amazon-linux-2023/faqs/', 'AWS Amazon Linux 2023 FAQs'],
            ['freebsd', 'freebsd-14-2', '14.2-RELEASE', null, 'RELEASE', 'amd64, arm64', '2024-12-03', '2026-09-30', null, 'supported', 'https://www.freebsd.org/security/', 'FreeBSD Security Information'],
            ['openbsd', 'openbsd-7-6', '7.6', null, 'Release', 'amd64, arm64', '2024-10-08', '2025-10-01', null, 'supported', 'https://www.openbsd.org/errata.html', 'OpenBSD Errata'],
            ['ibm-aix', 'aix-7-3', '7.3', null, 'Standard', 'POWER', '2021-12-10', null, null, 'supported', 'https://www.ibm.com/support/pages/aix-support-lifecycle-information', 'IBM AIX Support Lifecycle'],
            ['oracle-solaris', 'solaris-11-4', '11.4', null, 'Server', 'SPARC, x86_64', '2018-08-28', null, '2037-11-30', 'supported', 'https://www.oracle.com/us/support/library/lifetime-support-hardware-301321.pdf', 'Oracle Lifetime Support Policy'],
            ['windows-server', 'windows-server-2025', '2025', null, 'LTSC', 'x86_64', '2024-11-01', '2029-10-09', '2034-10-10', 'supported', 'https://learn.microsoft.com/en-us/lifecycle/products/windows-server-2025', 'Microsoft Lifecycle Policy'],
            ['windows-server', 'windows-server-2022', '2022', null, 'LTSC', 'x86_64', '2021-08-18', '2026-10-13', '2031-10-14', 'supported', 'https://learn.microsoft.com/en-us/lifecycle/products/windows-server-2022', 'Microsoft Lifecycle Policy'],
            ['windows-server', 'windows-server-2019', '2019', null, 'LTSC', 'x86_64', '2018-11-13', '2024-01-09', '2029-01-09', 'limited_maintenance', 'https://learn.microsoft.com/en-us/lifecycle/products/windows-server-2019', 'Microsoft Lifecycle Policy'],
            ['windows-server', 'windows-server-2012-r2', '2012 R2', null, 'LTSC', 'x86_64', '2013-10-18', '2018-10-09', '2023-10-10', 'eol', 'https://learn.microsoft.com/en-us/lifecycle/products/windows-server-2012-r2', 'Microsoft Lifecycle Policy'],
            ['windows-11', 'windows-11-26h2', '26H2', null, 'General Availability Channel', 'x86_64, arm64', '2026-09-29', '2028-10-10', '2029-10-09', 'supported', 'https://learn.microsoft.com/en-us/windows/release-health/windows11-release-information', 'Microsoft Windows 11 Release Information; update history: https://support.microsoft.com/en-us/topic/windows-11-update-history'],
            ['windows-11', 'windows-11-26h1', '26H1', null, 'General Availability Channel (new devices)', 'x86_64, arm64', '2026-02-10', '2028-03-14', '2029-03-13', 'supported', 'https://learn.microsoft.com/en-us/windows/release-health/windows11-release-information', 'Microsoft Windows 11 Release Information; update history: https://support.microsoft.com/en-us/topic/windows-11-update-history'],
            ['windows-11', 'windows-11-25h2', '25H2', null, 'General Availability Channel', 'x86_64, arm64', '2025-09-30', '2027-10-12', '2028-10-10', 'supported', 'https://learn.microsoft.com/en-us/windows/release-health/windows11-release-information', 'Microsoft Windows 11 Release Information; update history: https://support.microsoft.com/en-us/topic/windows-11-update-history'],
            ['windows-11', 'windows-11-24h2', '24H2', null, 'General Availability Channel', 'x86_64, arm64', '2024-10-01', '2026-10-13', '2027-10-12', 'supported', 'https://learn.microsoft.com/en-us/windows/release-health/windows11-release-information', 'Microsoft Windows 11 Release Information; update history: https://support.microsoft.com/en-us/topic/windows-11-update-history'],
            ['windows-11', 'windows-11-23h2', '23H2', null, 'General Availability Channel', 'x86_64, arm64', '2023-10-31', '2025-11-11', '2026-11-10', 'limited_maintenance', 'https://learn.microsoft.com/en-us/windows/release-health/windows11-release-information', 'Microsoft Windows 11 Release Information; update history: https://support.microsoft.com/en-us/topic/windows-11-update-history'],
            ['alpine-linux', 'alpine-linux-3-25', '3.25', null, 'Stable', 'x86_64, aarch64, armv7, ppc64le, s390x, riscv64', '2026-12-03', '2028-11-01', null, 'supported', 'https://www.alpinelinux.org/releases/', 'Alpine Linux Release Branches; security database: https://secdb.alpinelinux.org/'],
            ['azure-linux', 'azure-linux-4', '4.0', null, 'General-purpose server / Azure', 'x86_64, aarch64', '2026-11-17', null, null, 'supported', 'https://learn.microsoft.com/en-us/azure/azure-linux/release-cadence-lifecycle', 'Microsoft Azure Linux 4 GA announcement and security update guidance'],
            ['azure-linux', 'azure-linux-3', '3.0', null, 'Azure Kubernetes Service (AKS)', 'x86_64, aarch64', null, null, null, 'supported', 'https://learn.microsoft.com/en-us/azure/azure-linux/aks-support-cycle', 'Microsoft AKS Azure Linux support lifecycle; security update guidance: https://learn.microsoft.com/en-us/azure/azure-linux/manage-common-vulnerabilities-exposures'],
            ['container-optimized-os', 'cos-133-lts', '133', null, 'Long-Term Supported (LTS) milestone', 'x86_64, arm64', null, null, null, 'supported', 'https://docs.cloud.google.com/container-optimized-os/docs/concepts/versioning', 'Google COS versioning: LTS milestone supported through November 2028; release notes: https://docs.cloud.google.com/container-optimized-os/docs/release-notes/m133'],
            ['bottlerocket', 'bottlerocket-1-71-0', '1.71.0', null, 'AWS / Kubernetes and ECS variants', 'x86_64, arm64', '2026-12-07', null, null, 'supported', 'https://github.com/bottlerocket-os/bottlerocket/releases', 'Bottlerocket official release notes and security fixes'],
            ['flatcar-linux', 'flatcar-linux-4757-2-4', '4757.2.4', null, 'Stable channel', 'x86_64, arm64', '2026-11-24', null, null, 'supported', 'https://www.flatcar.org/releases/', 'Flatcar Stable channel releases and security information'],
            ['proxmox-ve', 'proxmox-ve-8', '8.x', null, 'Hypervisor', 'x86_64', '2023-06-22', '2026-08-31', null, 'supported', 'https://pve.proxmox.com/wiki/FAQ', 'Proxmox VE Support Lifecycle'],
        ];

        $insRel = $driver === 'mysql'
            ? $pdo->prepare('INSERT IGNORE INTO releases (product_id, slug, version, codename, edition, architectures, release_date, standard_eol_date, extended_eol_date, support_status, lifecycle_url, data_provenance, last_verified_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            : $pdo->prepare('INSERT OR IGNORE INTO releases (product_id, slug, version, codename, edition, architectures, release_date, standard_eol_date, extended_eol_date, support_status, lifecycle_url, data_provenance, last_verified_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

        foreach ($releases as $r) {
            $insRel->execute([
                $productIds[$r[0]],
                $r[1],
                $r[2],
                $r[3],
                $r[4],
                $r[5],
                $r[6],
                $r[7],
                $r[8],
                $r[9],
                $r[10],
                $r[11],
                $now,
                $now,
            ]);
        }

        $sources = [
            ['ubuntu_usn', 'Ubuntu Security Notices (USN JSON)', 'linux', 'Canonical', 'https://ubuntu.com/security/notices.json', 'ubuntu.com', 'https_json', 'automated', 120, 'Canonical / Ubuntu Security Notices public feed', 'Covers Ubuntu Server LTS/interim; ESM-only notices may require Ubuntu Pro metadata'],
            ['debian_tracker', 'Debian Security Tracker (JSON)', 'linux', 'Debian Project', 'https://security-tracker.debian.org/tracker/data/json', 'security-tracker.debian.org', 'https_json', 'automated', 120, 'Debian Security Tracker open data', 'Large JSON payload; per-package fixed versions across bookworm/bullseye/sid'],
            ['redhat_csaf', 'Red Hat Security Data API', 'linux', 'Red Hat', 'https://access.redhat.com/hydra/rest/securitydata/cve.json?after=2025-01-01&per_page=80', 'access.redhat.com', 'https_json', 'automated', 120, 'Red Hat Security Data API (public)', 'Covers RHEL CVEs & RHSA errata (2025-2026)'],
            ['msrc_cvrf', 'Microsoft MSRC Security Update Guide API', 'windows', 'Microsoft', 'https://api.msrc.microsoft.com/cvrf/v3.0/updates', 'api.msrc.microsoft.com', 'https_json', 'automated', 180, 'Microsoft MSRC Public API', 'Lists monthly Patch Tuesday CVRF documents and Windows Server KBs'],
            ['freebsd_rss', 'FreeBSD Security Advisories (RSS)', 'unix_like', 'FreeBSD Project', 'https://www.freebsd.org/security/feed.xml', 'www.freebsd.org', 'https_xml', 'automated', 180, 'FreeBSD Project Public Advisories', 'Official FreeBSD-SA advisories'],
            ['cisa_kev', 'CISA Known Exploited Vulnerabilities (KEV)', 'enrichment', 'CISA', 'https://www.cisa.gov/sites/default/files/feeds/known_exploited_vulnerabilities.json', 'www.cisa.gov', 'https_json', 'automated', 120, 'US Government Public Domain (CISA)', 'Enrichment only: active exploitation context, not vendor patch authority'],
            ['nvd_cve', 'NIST NVD CVE 2.0 API', 'enrichment', 'NIST', 'https://services.nvd.nist.gov/rest/json/cves/2.0?resultsPerPage=25', 'services.nvd.nist.gov', 'https_json', 'automated', 180, 'NIST NVD Public API (rate-limited)', 'Enrichment only: CVSS and CVE descriptions; vendor advisory takes precedence on fix status'],
            ['ibm_aix_manual', 'IBM AIX / IBM i Security Bulletins', 'unix', 'IBM', 'https://www.ibm.com/support/pages/security-bulletins', 'www.ibm.com', 'manual_reference', 'manual_only', 1440, 'IBM Support Portal', 'No unauthenticated machine-readable JSON/RSS feed verified; tracked as manual reference'],
            ['alpine_secdb', 'Alpine Linux Security Database', 'linux', 'Alpine Linux', 'https://secdb.alpinelinux.org/', 'secdb.alpinelinux.org', 'manual_reference', 'manual_only', 1440, 'Alpine Linux public security database', 'Official per-branch security database; no connector implemented yet'],
            ['azure_linux_msrc', 'Microsoft Azure Linux Security Updates', 'linux', 'Microsoft', 'https://learn.microsoft.com/en-us/azure/azure-linux/manage-common-vulnerabilities-exposures', 'learn.microsoft.com', 'manual_reference', 'manual_only', 1440, 'Microsoft Learn and MSRC security update guidance', 'Covers Azure Linux VM and AKS delivery models; automated MSRC ingestion not implemented'],
            ['cos_security_bulletins', 'Google Cloud / COS Security Bulletins', 'linux', 'Google', 'https://cloud.google.com/compute/docs/security-bulletins', 'cloud.google.com', 'manual_reference', 'manual_only', 1440, 'Google Cloud public security bulletins', 'Manual reference; COS milestone release notes identify fixed CVEs'],
            ['bottlerocket_releases', 'Bottlerocket Release Notes', 'linux', 'Amazon Web Services', 'https://github.com/bottlerocket-os/bottlerocket/releases', 'github.com', 'manual_reference', 'manual_only', 1440, 'Bottlerocket public release notes', 'Includes OS and security fixes; no connector implemented yet'],
            ['flatcar_releases', 'Flatcar Container Linux Releases', 'linux', 'Flatcar Project', 'https://www.flatcar.org/releases/', 'www.flatcar.org', 'manual_reference', 'manual_only', 1440, 'Flatcar public release notes', 'Release channels and security fixes are tracked manually until a connector is implemented'],
        ];

        $insSrc = $driver === 'mysql'
            ? $pdo->prepare('INSERT IGNORE INTO source_catalog (source_key, name, family, vendor_name, feed_url, allowed_host, fetch_method, automation_status, sla_minutes, license_terms, known_gaps) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            : $pdo->prepare('INSERT OR IGNORE INTO source_catalog (source_key, name, family, vendor_name, feed_url, allowed_host, fetch_method, automation_status, sla_minutes, license_terms, known_gaps) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

        foreach ($sources as $s) {
            $insSrc->execute($s);
        }
    }
}
