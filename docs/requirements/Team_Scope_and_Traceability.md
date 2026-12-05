# Team Scope and Artifact Traceability

<<<<<<< HEAD
The midterm contained two CRUD sets: Product Management and Raw Material Management. The final project adds User Management and Employees as CRUD sets and the Sales Report as an interactive use case. Pages are PHP backed by the SQLite database in DB/, with server-side login and role checks. The raw material use cases, diagrams, and wireframes were revised for the database version: stock changes are recorded under the signed-in employee, and data are saved permanently.
=======
The midterm contains two CRUD sets: Product Management and Raw Material Management. Login and home are included as the required basic pages. The front-end implementation uses HTML/CSS saved as PHP pages, supplemented by browser JavaScript and fictional temporary data. Database integration is excluded.
>>>>>>> 45a02a37dac06c71aee4ae4df83edb284cd40e95

| Use case | Use case document | Activity diagram | Wireframes | Page |
|---|---|---|---|---|
| UC-P01 Create Product | UC-P01_Create_Product.docx | AD-P01 | WF-P01, WF-P01E | products/create.php |
| UC-P02 Read Products | UC-P02_Read_Products.docx | AD-P02 | WF-P02, WF-P02D, WF-P02C | products/index.php, view.php, catalog.php |
| UC-P03 Update Product | UC-P03_Update_Product.docx | AD-P03 | WF-P03; WF-P01E validation pattern | products/edit.php |
| UC-P04 Delete or Inactivate Product | UC-P04_Delete_or_Inactivate_Product.docx | AD-P04 | WF-P04, WF-P04H, WF-P04B | products/delete.php |
| UC-M01 Create Raw Material | UC-M01_Create_Raw_Material.docx | AD-M01 | WF-M01, WF-M01E | materials/create.php |
| UC-M02 Read Raw Materials | UC-M02_Read_Raw_Materials.docx | AD-M02 | WF-M02, WF-M02D | materials/index.php, view.php |
| UC-M03 Update Raw Material | UC-M03_Update_Raw_Material.docx | AD-M03 | WF-M03, WF-M03A | materials/edit.php |
| UC-M04 Delete or Inactivate Raw Material | UC-M04_Delete_or_Inactivate_Raw_Material.docx | AD-M04 | WF-M04, WF-M04H, WF-M04S | materials/delete.php |
<<<<<<< HEAD
| UC-U01 Create User Account | UC-U01_Create_User_Account.docx | AD-U01 | WF-U01, WF-U01E | admin/users/create.php |
| UC-U02 Read User Accounts | UC-U02_Read_User_Accounts.docx | AD-U02 | WF-U02, WF-U02D | admin/users/index.php, view.php |
| UC-U03 Update User Account | UC-U03_Update_User_Account.docx | AD-U03 | WF-U03; WF-U01E validation pattern | admin/users/edit.php |
| UC-U04 Delete or Disable User Account | UC-U04_Delete_or_Disable_User_Account.docx | AD-U04 | WF-U04, WF-U04D | admin/users/delete.php |
| UC-E01 Create Employee | UC-E01_Create_Employee.docx | AD-E01 | WF-E01; WF-U01E validation pattern | employees/create.php |
| UC-E02 Read Employees | UC-E02_Read_Employees.docx | AD-E02 | WF-E02, WF-E02D | employees/index.php, view.php |
| UC-E03 Update Employee | UC-E03_Update_Employee.docx | AD-E03 | WF-E03 | employees/edit.php |
| UC-E04 Delete Employee or Disable Sign-in | UC-E04_Delete_Employee_or_Disable_Sign-in.docx | AD-E04 | WF-E04, WF-E04H | employees/delete.php |
| UC-R01 View Sales Report (interactive) | UC-R01_View_Sales_Report.docx | AD-R01 | WF-R01, WF-R01E | admin/sales-report.php |
| UC-A01 Login supporting model | Supporting model and login wireframe | Not a CRUD set | WF-A01 | security/login.php |
=======
| UC-A01 Login supporting model | Supporting model and login wireframe | Not part of the two CRUD design sets | WF-A01 | security/login.php |
>>>>>>> 45a02a37dac06c71aee4ae4df83edb284cd40e95
| Home navigation | Ordinary home page, not a data use case | Not applicable | Not required as a CRUD use case | index.php |

Use case documents are in docs/use-cases; diagram sources and images are in docs/activity-diagrams and docs/wireframes. The visual index is docs/design-atlas.html.

## Shared data design

DB/ERD.svg and DB/data-dictionary.md describe the proposed database. Product has one responsible employee. Products and materials are many-to-many through PRODUCT_MATERIAL, with a unique product/material pair and positive quantity per manufactured pair. Inventory adjustments link each stock change to a material and employee. ORDER_LINE retains the selling price at the time of sale. These relationships are design artifacts, not live database operations in the midterm.

## Rule checks and boundaries

- Product requirements and individual acceptance criteria are documented in Product_Requirements_and_Business_Rules.docx.
- Raw materials with any adjustment history are retained and inactivated. The revised code and UC-M04 count initial counts and corrections as history.
- A material unit is locked when stock, adjustment history, or product links exist. The save handler retains the stored unit.
- The current verification record distinguishes isolated rule checks from historical browser checks and outstanding team testing.
- Real authorization, database persistence, historical transaction-price verification, and automatic production/material consumption remain later work.
