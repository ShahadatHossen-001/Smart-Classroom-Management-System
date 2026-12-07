# Deploying SCSMS on GitHub + Render

This project is pre-configured with Docker (`Dockerfile`, `docker-entrypoint.sh`, `render.yaml`) and environment-based database settings so it runs on **Render.com** using a free managed **MySQL** database (such as **Aiven** or **TiDB Cloud**).

> **Note:** Render offers free Docker Web Services, but does not offer a free permanent MySQL database natively. Using a free external MySQL database (Aiven Free MySQL or TiDB Cloud Serverless) keeps the entire setup **100% free**.

---

## Step 1: Create a Free Cloud MySQL Database

Pick either of these permanent free-tier MySQL providers (no credit card required):

### Option A: Aiven Free MySQL (Recommended)
1. Sign up at [aiven.io](https://aiven.io/) and click **Create Service** -> **MySQL** -> select the **Free** plan.
2. Once running, open **Service Overview** and copy these 5 values:
   - **Host** (`DB_HOST`)
   - **Port** (`DB_PORT`, e.g., `24156`)
   - **Database Name** (`DB_NAME`, usually `defaultdb`)
   - **User** (`DB_USER`, usually `avnadmin`)
   - **Password** (`DB_PASS`)

### Option B: TiDB Cloud Serverless (MySQL 8 Compatible)
1. Sign up at [tidbcloud.com](https://tidbcloud.com/) and create a **Serverless** cluster (Free Tier).
2. Click **Connect** and copy `Host`, `Port` (`4000`), `User`, `Password`, and database (`test` or create `scsms_db`).

---

## Step 2: Push This Project to GitHub

1. Create a new empty repository on [github.com/new](https://github.com/new) (e.g., `scsms-bau`). Do **not** initialize with a README.
2. In your project folder (`c:\Users\shaha\L2S2\IP\SCSMS`), run:

```powershell
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/scsms-bau.git
git push -u origin main
```

---

## Step 3: Deploy on Render

1. Go to [dashboard.render.com](https://dashboard.render.com/) and sign in with **GitHub**.
2. Click **New +** -> **Blueprint** (recommended, uses `render.yaml`) **OR** **New +** -> **Web Service**.
   - Select your `scsms-bau` GitHub repository.
   - If using **Web Service** manually:
     - **Language / Runtime**: `Docker`
     - **Instance Type**: `Free`
     - **Health Check Path**: `/index.php`
3. Under **Environment Variables**, add your MySQL credentials from Step 1:

| Key | Value |
| :--- | :--- |
| `APP_ENV` | `production` |
| `AUTO_INIT_DB` | `true` |
| `DB_HOST` | *(your MySQL host)* |
| `DB_PORT` | *(your MySQL port, e.g. `24156` or `4000`)* |
| `DB_NAME` | *(your database name, e.g. `defaultdb` or `test`)* |
| `DB_USER` | *(your MySQL username)* |
| `DB_PASS` | *(your MySQL password)* |
| `DB_SSL` | `true` |
| `SETUP_TOKEN` | *(any random secret password you choose)* |

4. Click **Deploy Web Service**.

---

## Step 4: Automatic Database Setup

Because `AUTO_INIT_DB=true` is enabled in `render.yaml`:
- When Render boots the Docker container for the first time, `database/init_db.php` automatically checks your MySQL database.
- If the `users` table does not exist yet, it automatically creates all 8 tables and seeds all **BAU CSM teachers**, **maintenance engineers**, and **30 Bioinformatics Batch 04 students** (default password: `password123`).
- On subsequent restarts/redeploys, it preserves your live data without overwriting anything.

*(Optional)* If you ever need to reset the database manually from the browser, open `https://your-app.onrender.com/database/setup.php` and enter your `SETUP_TOKEN`.

---

## Important Note About Free-Tier Hosting
- Render's Free Web Service spins down after 15 minutes of inactivity and takes ~30–50 seconds to wake up on the next visit.
- Uploaded complaint images stored in `uploads/problems/` on Render's free ephemeral disk reset when the service redeploys or restarts. Database records (users, schedules, bookings, problem tickets, notifications) stay permanently stored in your external MySQL database.
