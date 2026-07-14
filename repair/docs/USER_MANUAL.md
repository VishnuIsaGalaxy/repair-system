# User Manual / คู่มือการใช้งาน

## Table of Contents
1. Getting Started
2. Dashboard Overview
3. User Management
4. Personnel Management
5. Department Management
6. News Management
7. Document Management
8. Equipment Management
9. Vehicle Management
10. Reports and Export

---

## 1. Getting Started / เริ่มต้นใช้งาน

### Login
1. Open browser and go to: `http://localhost/test/login.php`
2. Enter your **username** and **password**
3. Check "Remember me" to stay logged in
4. Click **เข้าสู่ระบบ** (Login)

### First Time Login
- Default credentials will be provided by Administrator
- You must change your password on first login
- Go to: Profile → Change Password

### Dashboard
After successful login, you'll see the main dashboard with:
- Quick statistics
- Chart visualization
- Recent activities
- System notifications

---

## 2. Dashboard Overview / ภาพรวมแดชบอร์ด

The dashboard displays:

### Statistics Cards
- **Personnel**: Total number of active employees
- **Departments**: Number of active departments
- **News**: Published news articles
- **Documents**: Total documents in system
- **Equipment**: Active equipment count
- **Vehicles**: Active vehicles
- **Users**: System users
- **Events**: Upcoming events

### Charts & Analytics
- **Personnel by Department**: Bar chart showing distribution
- **News Statistics**: Publishing trends
- **Document Status**: Current status breakdown
- **System Usage**: Login activity graph

### Quick Actions
- Create new document
- Add new personnel
- Publish news
- View pending items

---

## 3. User Management / การจัดการผู้ใช้งาน

### View Users
1. Navigate to: **Settings → User Management**
2. See list of all system users
3. Search by username or email
4. Filter by role

### Create New User
1. Click **Add User** button
2. Fill in required fields:
   - Username (min 3 characters)
   - Email address
   - Full name
   - Role (Admin, Director, Manager, Officer, Staff, Guest)
   - Password (min 8 characters)
3. Click **Create**

### Edit User
1. Click **Edit** button on user row
2. Modify information as needed
3. Click **Save Changes**

### Delete User
1. Click **Delete** button
2. Confirm deletion
3. User account will be deactivated

### Change Password
1. Go to: **Profile → Change Password**
2. Enter current password
3. Enter new password (min 8 characters)
4. Confirm new password
5. Click **Change Password**

### User Roles

| Role | Permissions |
|------|-------------|
| **Admin** | Full system access, all settings |
| **Director** | All modules, approvals, reports |
| **Manager** | Department operations, data management |
| **Officer** | Data entry, document handling |
| **Staff** | View own profile, limited access |
| **Guest** | View public content only |

---

## 4. Personnel Management / การจัดการบุคลากร

### View Personnel List
1. Go to: **Personnel → Personnel List**
2. See all active personnel
3. Use filters:
   - Department
   - Position
   - Status

### Add Personnel
1. Click **Add Personnel** button
2. Fill in personal information:
   - Personnel Code
   - ID Card Number
   - First Name / Last Name
   - Date of Birth
   - Gender
   - Email
   - Phone
3. Fill in work information:
   - Department
   - Position
   - Hire Date
   - Employment Type
4. Add photo (optional)
5. Click **Save**

### Edit Personnel
1. Click personnel name or **Edit** button
2. Update information
3. Click **Save Changes**

### View Personnel Details
1. Click on personnel name
2. See full profile including:
   - Personal information
   - Education history
   - Work experience
   - Training records
   - Documents

### Add Education History
1. Open personnel profile
2. Click **Education** tab
3. Click **Add Education**
4. Enter:
   - Education level
   - Field of study
   - Institution
   - Graduation year
5. Click **Save**

### Add Work Experience
1. Open personnel profile
2. Click **Work History** tab
3. Click **Add Experience**
4. Enter work details
5. Click **Save**

### Add Training Records
1. Open personnel profile
2. Click **Training** tab
3. Click **Add Training**
4. Enter training information
5. Attach certificate (optional)
6. Click **Save**

### Export Personnel
1. Go to Personnel List
2. Click **Export** button
3. Choose format:
   - Excel (.xlsx)
   - PDF (.pdf)
   - CSV (.csv)
4. Download file

---

## 5. Department Management / การจัดการหน่วยงาน

### View Departments
1. Go to: **Organization → Departments**
2. See organization structure
3. Click department to expand sub-departments

### Create Department
1. Click **Add Department** button
2. Fill in:
   - Department Name
   - Code (unique identifier)
   - Head (select from users)
   - Description
   - Color (for identification)
3. Click **Create**

### Edit Department
1. Click **Edit** button
2. Update information
3. Click **Save Changes**

### View Personnel by Department
1. Click on department
2. See all personnel in that department
3. Can add/remove personnel

### Department Hierarchy
1. Go to **Organization → Hierarchy**
2. See visual organization structure
3. Drag to reorganize (if permission allows)

---

## 6. News Management / การจัดการข่าว

### View News
1. Go to: **News & PR → News List**
2. Filter by:
   - Category
   - Status
   - Author

### Create News Article
1. Click **Create News** button
2. Fill in:
   - Title
   - Category
   - Content (use editor toolbar)
   - Tags
3. Optional:
   - Featured image
   - Excerpt
   - Mark as featured
   - Pin to top
4. Choose status:
   - Draft (not visible)
   - Published (visible to all)
5. Click **Publish**

### Edit News
1. Find article in list
2. Click **Edit** button
3. Update content
4. Click **Save**

### Publish/Unpublish News
1. Find draft article
2. Click **Publish** to make public
3. Click **Unpublish** to hide

### Featured News
1. Click **Make Featured** to highlight on homepage
2. Click **Remove from Featured** to unhighlight

### Delete News
1. Click **Delete** button
2. Confirm deletion
3. Article will be archived

---

## 7. Document Management / การจัดการเอกสาร

### View Documents
1. Go to: **Document Management → Documents**
2. See all registered documents
3. Filter by:
   - Category
   - Status
   - Date range

### Register New Document
1. Click **Register Document** button
2. Enter:
   - Document Number (auto-generated or manual)
   - Title / Subject
   - Category
   - Document Date
   - Sender / Recipient
   - Priority
3. Attach PDF file (optional)
4. Click **Register**

### Track Document Status
1. Click on document
2. Update status:
   - Received
   - Sent
   - Processing
   - Completed
   - Archived

### Generate QR Code
1. Open document
2. Click **Generate QR Code**
3. QR code will be created for tracking

### Download Document
1. Find document in list
2. Click **Download** button
3. PDF will be downloaded

### Export Documents
1. Go to Documents list
2. Click **Export** button
3. Choose format (Excel, PDF, CSV)
4. Download file

---

## 8. Equipment Management / การจัดการครุภัณฑ์

### View Equipment
1. Go to: **Assets → Equipment**
2. See all active equipment
3. Filter by:
   - Category
   - Status
   - Location

### Add Equipment
1. Click **Add Equipment** button
2. Fill in:
   - Equipment Code (unique)
   - Name
   - Category
   - Brand / Model
   - Serial Number
   - Purchase Date
   - Purchase Price
   - Location
   - Responsible Person
3. Upload photo (optional)
4. Click **Save**

### Borrow Equipment
1. Find equipment
2. Click **Borrow** button
3. Enter:
   - Borrower name
   - Purpose
   - Return date
4. Click **Borrow**

### Return Equipment
1. Find borrowed equipment
2. Click **Return** button
3. Confirm return
4. Equipment status updated

### Report Maintenance
1. Open equipment
2. Click **Report Issue** button
3. Describe maintenance need
4. Click **Submit**

### Generate QR Code
1. Open equipment
2. Click **Generate QR Code**
3. Use for tracking/scanning

---

## 9. Vehicle Management / การจัดการรถราชการ

### View Vehicles
1. Go to: **Fleet → Vehicles**
2. See all vehicles
3. Filter by status

### Add Vehicle
1. Click **Add Vehicle** button
2. Fill in:
   - License Plate
   - Brand / Model
   - Year
   - Type
   - Color
   - Fuel Type
   - Purchase Date
   - Insurance Details
3. Assign responsible person
4. Click **Save**

### Book Vehicle
1. Click **Book Now** button
2. Select:
   - Date
   - Time (start & end)
   - Purpose
   - Destination
3. Click **Submit Request**
4. Wait for approval

### My Bookings
1. Go to **My Bookings**
2. See your vehicle reservations
3. Status:
   - Pending (awaiting approval)
   - Approved (confirmed)
   - Completed (used)

### Vehicle Maintenance
1. Open vehicle
2. Click **Report Maintenance**
3. Enter:
   - Maintenance type
   - Mileage
   - Description
   - Cost
4. Click **Report**

### Check Insurance/Tax
1. Open vehicle
2. See expiry dates
3. System alerts when expiring soon

---

## 10. Reports & Export / รายงานและส่งออก

### Available Reports
- **Personnel Report**: Staff directory, statistics
- **Equipment Report**: Asset inventory, value
- **Vehicle Report**: Fleet status, maintenance
- **Document Report**: Document log, statistics
- **News Report**: Publishing statistics
- **System Report**: User activities, login logs

### Generate Report
1. Go to: **Reports → [Report Type]**
2. Choose filters:
   - Date range
   - Category
   - Status
   - Department
3. Click **Generate**

### Export Options
- **Excel**: Detailed data, sorting capable
- **PDF**: Formatted, printable
- **CSV**: For data analysis

### Schedule Report
1. Go to Reports
2. Click **Schedule Report**
3. Set frequency (daily, weekly, monthly)
4. Select recipients
5. Click **Schedule**

### Print
1. Generate or view report
2. Click **Print** button
3. System will open print dialog
4. Configure printer settings
5. Print document

---

## Troubleshooting / แก้ไขปัญหา

### Cannot Login
- Check username/password spelling
- Verify account is active
- Clear browser cache and cookies
- Try a different browser

### Page Loading Slowly
- Close other browser tabs
- Clear browser cache
- Check internet connection
- Contact administrator

### Cannot Upload File
- Check file size (max 50MB)
- Check file format is allowed
- Verify folder permissions
- Try different file

### Form Won't Submit
- Check all required fields filled
- Verify CSRF token present
- Check browser console for errors
- Try refreshing page

### Data Not Saving
- Check internet connection
- Verify you have edit permissions
- Check server logs
- Contact administrator

---

## Keyboard Shortcuts / ทางลัด

| Key | Action |
|-----|--------|
| Ctrl+S | Save form |
| Ctrl+P | Print page |
| Ctrl+F | Search/Find |
| Escape | Close modal |
| Enter | Submit form |
| Tab | Move to next field |

---

## Tips & Tricks / เคล็ดลับ

1. Use **Global Search** to find anything quickly
2. Set **Remember Me** on login for convenience
3. Use **Filters** to narrow down large lists
4. **Export regularly** to backup important data
5. Check **Notifications** for system updates
6. Review **Activity Log** to track changes
7. Use **Advanced Search** for complex queries
8. Organize by **Categories** for better management

---

## Getting Help / ขอความช่วยเหลือ

- **Online Help**: Click **?** icon on any page
- **FAQ**: Go to Help → FAQ
- **Contact IT**: admin@organization.com
- **Report Issue**: Help → Report Bug

---

**Last Updated**: 2026-07-03
**Version**: 1.0.0
