# Staff 修改成绩和班级功能 - 使用指南

## 功能概述

此功能允许 staff（教职工）提交学生的**成绩修改**和**班级调整**请求，但所有修改必须经过 admin（管理员）审批后才能生效。

## 主要特性

### 1. Staff 功能
- **查看学生信息**：staff 可以查看所负责班级学生的基本信息
- **修改基本资料**：可以直接修改学生的姓名、性别、种族、宗教（无需审批）
- **申请修改成绩**：可以提交学生成绩修改申请（需要 admin 审批）
- **申请调整班级**：可以提交学生班级调整申请（需要 admin 审批）
- **查看申请历史**：可以查看所有提交的申请及其审批状态

### 2. Admin 功能
- **查看所有待审批请求**：在 dashboard 上显示待审批的请求数量
- **审批成绩修改**：可以批准或拒绝 staff 提交的成绩修改申请
- **审批班级调整**：可以批准或拒绝 staff 提交的班级调整申请
- **添加审批意见**：审批时可以填写备注说明

## 安装步骤

### 1. 运行数据库迁移脚本

执行以下 SQL 脚本来创建必要的数据库表：

```bash
# 登录 MySQL
mysql -u root -p

# 选择数据库
USE auto_class_separation;

# 运行迁移脚本
SOURCE migration_add_change_requests.sql;
```

或者直接导入：

```bash
mysql -u root -p auto_class_separation < migration_add_change_requests.sql
```

### 2. 验证安装

登录系统后：
- **Admin**：访问 `dashboard.php`，如果有待审批的请求，会看到提示卡片
- **Staff**：访问 `staff_students.php`，可以看到学生列表中的"View/Edit Marks"和"Change Class"按钮

## 使用说明

### Staff 提交流程

#### 修改学生成绩

1. 进入 **Students** 页面 (`staff_students.php`)
2. 找到要修改成绩的学生
3. 点击 **"View/Edit Marks"** 按钮
4. 在学生成绩弹窗中，点击该科目的 **"Change"** 按钮
5. 填写新成绩和修改原因
6. 点击 **"Submit Request"** 提交申请
7. 等待 admin 审批

#### 调整学生班级

1. 进入 **Students** 页面 (`staff_students.php`)
2. 找到要调整班级的学生
3. 点击 **"Change Class"** 按钮
4. 填写新班级和调整原因
5. 点击 **"Submit Request"** 提交申请
6. 等待 admin 审批

#### 直接修改学生基本信息

1. 进入 **Students** 页面 (`staff_students.php`)
2. 找到要修改的学生
3. 点击 **"Edit"** 按钮
4. 修改姓名、性别、种族、宗教等信息
5. 点击 **"Save"** 保存（立即生效，无需审批）

### Admin 审批流程

#### 查看待审批请求

1. 登录 admin 账号
2. 访问 **Dashboard** (`dashboard.php`)
3. 如果有待审批的请求，会看到黄色的提示卡片
4. 点击 **"Review Requests"** 按钮进入审批页面

#### 审批请求

1. 进入 **Requests** 页面 (`manage_change_requests.php`)
2. 查看所有请求（包括成绩修改和班级调整）
3. 对于待审批的请求（状态为 pending）：
   - 点击 **"Approve"** 批准
   - 点击 **"Reject"** 拒绝
4. 在弹窗中可以填写审批意见（可选）
5. 点击 **"Confirm"** 确认审批

#### 审批后的效果

- **批准后**：
  - 成绩修改：学生的成绩会立即更新
  - 班级调整：学生的班级会立即更新
  - staff 会收到通知
  
- **拒绝后**：
  - 申请状态变为 rejected
  - staff 会收到通知和拒绝原因（如果填写了）

## 文件变更清单

本次功能更新涉及以下文件：

### 新增文件
- `migration_add_change_requests.sql` - 数据库迁移脚本

### 修改文件
- `staff_students.php` - 添加成绩和班级修改功能
- `staff_change_requests.php` - 显示所有类型的修改请求
- `manage_change_requests.php` - 支持成绩和班级修改的审批
- `dashboard.php` - 添加待审批请求数量显示
- `staff_reports.php` - 添加获取学生成绩的 API 接口

## 数据库表结构

### mark_change_requests 表

用于存储成绩修改申请：

```sql
CREATE TABLE mark_change_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    staff_user_id INT NOT NULL,           -- 提交申请的 staff ID
    student_id INT NOT NULL,               -- 学生 ID
    subject_id INT NOT NULL,               -- 科目 ID
    old_mark DECIMAL(5,2),                 -- 原成绩
    new_mark DECIMAL(5,2) NOT NULL,        -- 新成绩
    reason TEXT,                           -- 修改原因
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_user_id INT,                     -- 审批的 admin ID
    admin_note TEXT,                       -- 审批意见
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,            -- 审批时间
    FOREIGN KEY (staff_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE SET NULL
);
```

## 权限说明

### Staff 权限
- 只能修改自己负责班级的学生
- 不能直接修改学生成绩和班级
- 可以提交成绩和班级修改申请
- 可以查看所有自己提交的申请

### Admin 权限
- 可以审批所有 staff 提交的申请
- 可以直接修改任何学生信息
- 可以查看所有申请记录

## 常见问题

### Q: staff 为什么看不到某些学生？
A: staff 只能看到自己负责班级（在 staff_class_assignments 表中定义的）的学生。

### Q: 提交申请后多久能生效？
A: 申请提交后不会立即生效，需要 admin 审批通过后才会更新学生信息。

### Q: 如何知道申请被批准或拒绝了？
A: 审批后系统会发送通知到 staff 的通知中心（notifications 表），staff 登录后可以在 Notifications 页面查看。

### Q: 可以撤回已提交的申请吗？
A: 当前版本不支持撤回申请，但可以联系 admin 忽略该申请。

## 技术支持

如有问题，请联系系统管理员或查看项目文档。
