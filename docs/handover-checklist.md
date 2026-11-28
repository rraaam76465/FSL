# First Streamline Water Works — Handover Checklist

Complete all items below before handing over the system to the partner.

---

## 1. Security — Do This First

- [ ] **Change the admin password**
  - Log in as `admin` → Utilities → User Access → click Edit on the admin account
  - Change from the default `admin123` to a strong password
  - Write the new password down and give it to the authorized person only

- [ ] **Change or remove the installation key**
  - The file `installation.php` in the project root has a hardcoded key `firststreamline2025`
  - Either delete `installation.php` entirely (safest), or open it and change the key to something random
  - Once the database is set up and confirmed working, this file is no longer needed

- [ ] **Remove Claude-related files** (not for the partner to see)
  - Delete `CLAUDE.md` from the project root
  - Delete the `.claude/` folder from the project root
  - These are development tools, not part of the system

---

## 2. User Accounts — Set Up Before Handover

Create an account for each staff member who will use the system:

- [ ] At least one **admin** or **manager** account for the office supervisor
- [ ] **Billing** accounts for billing department staff
- [ ] **Encoder** accounts for field/data entry staff
- [ ] **Cashier** accounts for collection staff
- [ ] **Accounting** accounts for finance staff (if applicable)

Go to: **Utilities → User Access → Add User**

> Do not share the `admin` account. Each person should have their own login for the audit trail to work correctly.

---

## 3. System Settings — Verify Before Go-Live

- [ ] **Verify villages are correct**
  Go to Utilities → App Settings → Villages. Confirm all 35 subdivisions are listed and have correct names and village codes.

- [ ] **Verify rate classes exist**
  Go to Utilities → App Settings → Rate Classes. Confirm RES (Residential) and COM (Commercial) rates are set correctly.

- [ ] **Verify payment methods**
  Go to Utilities → App Settings → Banks. Confirm active payment methods (Cash, Bank Transfer) are listed.

- [ ] **Verify water tanks / meter sizes** are populated if used in billing.

---

## 4. Data Verification — Spot Check the Imported Data

- [ ] **Search for 5–10 known customers** by name and confirm their details (village, block/lot, CIC, status) match the masterlist
- [ ] **Check meter photos** — open a few customer profiles and confirm photos display correctly
- [ ] **Check apartment unit CICs** — search for a known apartment address (e.g. Block 1 Lot 2) and confirm units A, B, C each have their own CIC (e.g. `A1-0102A-001`, `A1-0102B-001`)
- [ ] **Check customer statuses** — confirm active/disconnected/inactive counts look right (6,018 active / 351 disconnected / 725 inactive)

---

## 5. Test the Full Billing Cycle

Do a complete dry run before the first real billing cycle:

- [ ] **Create a test billing period** (Transactions → Billing — create a period with a date range)
- [ ] **Prepare billing** for one village (Transactions → Prepare Billing → select village → set route → save)
- [ ] **Enter test readings** as the encoder (Transactions → Encoding → enter readings for a few customers)
- [ ] **Verify readings** (Transactions → Verification → approve the readings)
- [ ] **Generate bills** (Transactions → Billing → generate for the test period)
- [ ] **Process a test payment** (Transactions → Payments → pay one of the test bills)
- [ ] **Cancel the test payment** (Transactions → Cancel O.R. → cancel the test OR)
- [ ] Delete the test billing period when done (or note it as a test)

---

## 6. Network Access

- [ ] **Confirm the server IP address** is stable (set a static IP on the server machine to prevent it from changing)
  - Windows: Control Panel → Network → Adapter Settings → right-click → Properties → IPv4 → Use the following IP address
- [ ] **Test access from another workstation** — open a browser on a different computer and navigate to `http://[server-ip]/firststreamline`
- [ ] **Confirm Laragon is set to start on Windows startup** — right-click Laragon tray icon → check "Run on startup" (so the system comes back up automatically after a power outage or restart)

---

## 7. Documentation — Hand Over to the Right People

- [ ] **Admin/IT person** receives: `docs/admin-guide.md`
- [ ] **Billing/Operations staff** receives: `docs/user-guide.md`
- [ ] **Developer** (if any) receives: `docs/developer-notes.md`
- [ ] **All credentials** (admin password, server IP, DB access) given to a single responsible person in writing

---

## 8. Known Items to Address After Handover

These are not blocking but should be done eventually:

- **Contract TIF scans**: 2,500 customers have contract scan paths in the system but the actual TIF files have not been copied to the server. If the scanned files are stored on another computer, copy them to `uploads/customers/scanned contract/` following the existing folder structure.
- **Backup routine**: Set a reminder to export the database weekly. No automated backup is currently configured.
- **Staff training**: Walk through the user guide with each role group before the first real billing cycle.

---

## Sign-Off

| Item | Completed by | Date |
|------|-------------|------|
| Passwords changed | | |
| User accounts created | | |
| Data spot-checked | | |
| Billing cycle tested | | |
| Network access confirmed | | |
| Documentation handed over | | |
| System handed over | | |
