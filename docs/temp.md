1️⃣ Container.php (الأساس)
phpsrc/Container/Container.php

Binding Services
Resolving Dependencies
Singleton Support
Auto-wiring

2️⃣ Application.php (المدير)
phpsrc/Foundation/Application.php

يمسك الـ Container
يسجل الـ Core Services
Boot الفريموورك

3️⃣ Router.php (النظام)
phpsrc/Routing/Router.php
src/Routing/Route.php

تسجيل الـ Routes
Matching الـ Requests

4️⃣ Kernel.php (المعالج)
phpsrc/Foundation/Kernel.php

يستقبل Request
يمرره للـ Router
يرجع Response

5️⃣ تحديث Entry Point
phppublic/index.php (نعيد كتابته بالكامل)
