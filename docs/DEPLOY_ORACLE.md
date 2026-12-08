# Deploy to an Oracle Cloud Always Free VM

This gives you a full server with SSH, so the app runs exactly like it does locally. `deploy/oracle-setup.sh` automates the server setup.

Before you start, check the current Always Free terms at <https://www.oracle.com/cloud/free/> and the FAQ at <https://www.oracle.com/cloud/free/faq/>. Points to know from the FAQ: a credit/debit card is required for identity verification (prepaid, virtual, single-use and PIN-only debit cards are not accepted), temporary authorization holds may appear and are normally released, and accounts left idle for 30 days or more can be suspended or terminated.

## 1. Create the account and the VM

1. Sign up for Oracle Cloud Free Tier. The home region cannot be changed later, choose one close to your users (for example Singapore or Tokyo if listed).
2. Console, Compute, Instances, Create instance:
   - Image: Canonical Ubuntu 24.04.
   - Shape: pick an Always Free eligible shape. An Ampere A1 (Arm) shape such as 2 OCPU and 12 GB RAM is comfortable. If you get "Out of host capacity", retry later or use the Always Free AMD micro shape (1 GB RAM; add swap, see the end of this page).
   - Download the SSH key pair offered by the wizard, or paste your own public key.
   - Assign a public IPv4 address.
3. Note the public IP. If possible reserve it (Networking, Reserved public IPs) so it does not change.

## 2. Open ports 80 and 443

Two places must allow them:

1. Console: Networking, Virtual Cloud Networks, your VCN, Security Lists, add **ingress rules** for TCP port 80 and 443 from `0.0.0.0/0`.
2. Inside the VM (Ubuntu images from Oracle ship with restrictive iptables rules):

```bash
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 443 -j ACCEPT
sudo netfilter-persistent save
```

If `netfilter-persistent` is missing: `sudo apt install iptables-persistent`.

## 3. Get a domain name

Let's Encrypt needs a name that points to your IP. Free options:

- A free dynamic-DNS subdomain such as DuckDNS (`yourname.duckdns.org`): create it and set it to the VM's public IP.
- A name derived from the IP, such as `203-0-113-10.sslip.io` for IP 203.0.113.10 (no signup).
- Your own domain: add an `A` record to the IP.

Check these services are still available and note their rate limits before relying on them.

## 4. Push the code to GitHub

The script clones your repository. Make sure everything is committed and pushed. For a private repository use a token in the URL (`https://<token>@github.com/you/cargotrace.git`) or add a deploy key.

## 5. Run the setup script

```bash
ssh -i your-key.pem ubuntu@<public-ip>
sudo apt-get update && sudo apt-get install -y git
git clone https://github.com/you/cargotrace.git
cd cargotrace
sudo bash deploy/oracle-setup.sh https://github.com/you/cargotrace.git ravuel.duckdns.org you@example.com
```

Arguments: repository URL, domain name, e-mail for Let's Encrypt. Add `--no-seed` as a fourth argument to skip demo data.

The script installs nginx, PHP-FPM, MariaDB, Composer and Node 22, creates the database and a dedicated database user with a random password, clones into `/var/www/ravuel`, builds the app, writes `.env` from `.env.production.example`, migrates, seeds demo data, replaces the demo password with a random one, caches config, routes and views, configures nginx and requests the HTTPS certificate.

At the end it prints the demo accounts and the generated password. Save it immediately.

## 6. Verify

Follow the smoke test in [`DEPLOYMENT.md`](DEPLOYMENT.md#smoke-test-after-deployment).

## Updating

```bash
sudo bash /var/www/ravuel/deploy/update.sh
```

It puts the site in maintenance mode, pulls, installs dependencies, rebuilds assets, migrates, refreshes caches and brings the site back.

## Backups

A nightly dump kept for 14 days. Run `sudo crontab -e` and add:

```
0 2 * * * mysqldump --single-transaction ravuel | gzip > /var/backups/ravuel-$(date +\%F).sql.gz && find /var/backups -name 'ravuel-*.sql.gz' -mtime +14 -delete
```

Copy a dump off the server now and then (`scp`), a backup that lives only on the same VM is not enough.

## Operations

- Logs: `/var/www/ravuel/storage/logs/laravel.log` and `/var/log/nginx/error.log`.
- Health check: `https://your-domain/up`.
- Certificate renewal is automatic (certbot timer). Test with `sudo certbot renew --dry-run`.
- Keep the system patched: `sudo apt-get update && sudo apt-get -y upgrade`.
- Log in to the Oracle console now and then and keep the site in use, idle accounts and resources can be reclaimed according to Oracle's terms.

## Small VM (1 GB RAM): add swap

`npm run build` can run out of memory on the AMD micro shape:

```bash
sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile
sudo mkswap /swapfile && sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

Alternatively build the assets on your PC, and copy `public/build` to the server with `scp`.
