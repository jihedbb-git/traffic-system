<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دفع المخالفة - نظام المخالفات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #4cc9f0;
            --danger-color: #f72585;
            --light-color: #f8f9fa;
            --dark-color: #212529;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .payment-container {
            max-width: 800px;
            width: 100%;
        }
        
        .payment-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .payment-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 25px;
            text-align: center;
        }
        
        .payment-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        
        .payment-body {
            padding: 30px;
        }
        
        .violation-details {
            background-color: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            border-right: 5px solid var(--primary-color);
        }
        
        .amount-display {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--danger-color);
            margin: 10px 0;
            text-align: center;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        .btn-pay {
            background: linear-gradient(135deg, var(--success-color) 0%, var(--primary-color) 100%);
            border: none;
            padding: 15px;
            font-weight: bold;
            font-size: 1.1rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            color: white;
        }
        
        .btn-pay:hover {
            transform: translateY(-3px);
            box-shadow: 0 7px 14px rgba(76, 201, 240, 0.4);
            color: white;
        }
        
        .payment-methods {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            gap: 10px;
        }
        
        .payment-method {
            flex: 1;
            text-align: center;
            padding: 15px 10px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .payment-method:hover, .payment-method.active {
            border-color: var(--primary-color);
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .payment-method i {
            font-size: 1.8rem;
            margin-bottom: 8px;
            color: #6c757d;
        }
        
        .payment-method.active i {
            color: var(--primary-color);
        }
        
        .security-notice {
            text-align: center;
            margin-top: 20px;
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .card-preview {
            height: 180px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            padding: 20px;
            color: white;
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }
        
        .card-preview::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(25deg);
        }
        
        .card-chip {
            width: 50px;
            height: 40px;
            background: linear-gradient(135deg, #ffd166 0%, #ff9e00 100%);
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .card-number {
            font-size: 1.5rem;
            letter-spacing: 2px;
            margin-bottom: 20px;
            font-family: monospace;
        }
        
        .card-details {
            display: flex;
            justify-content: space-between;
        }
        
        .card-holder, .card-expiry {
            font-size: 0.9rem;
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        
        .step {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            font-weight: bold;
            color: #6c757d;
        }
        
        .step.active {
            background: var(--primary-color);
            color: white;
        }
        
        .step-line {
            flex: 1;
            height: 3px;
            background: #e9ecef;
            margin: 0 5px;
            align-self: center;
        }
        
        .step-line.active {
            background: var(--primary-color);
        }
        
        .form-section {
            display: none;
        }
        
        .form-section.active {
            display: block;
        }
        
        @media (max-width: 768px) {
            .payment-methods {
                flex-direction: column;
            }
            
            .card-preview {
                height: 160px;
            }
            
            .card-number {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="payment-card">
            <div class="payment-header">
                <div class="payment-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <h3 class="mb-2">دفع المخالفة المرورية</h3>
                <p class="mb-0">الرجاء إكمال عملية الدفع لتسوية المخالفة</p>
            </div>
            
            <div class="payment-body">
                <!-- مؤشر الخطوات -->
                <div class="step-indicator">
                    <div class="step active">1</div>
                    <div class="step-line"></div>
                    <div class="step">2</div>
                    <div class="step-line"></div>
                    <div class="step">3</div>
                </div>
                
                <!-- تفاصيل المخالفة -->
                <div class="violation-details">
                    <h5 class="fw-bold mb-3"><i class="fas fa-file-invoice me-2"></i>تفاصيل المخالفة</h5>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <small class="text-muted">رقم المخالفة:</small>
                            <div class="fw-bold">VL-2023-75842</div>
                        </div>
                        <div class="col-md-6 mb-2">
                            <small class="text-muted">نوع المخالفة:</small>
                            <div class="fw-bold">تجاوز السرعة المسموحة</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <small class="text-muted">المركبة:</small>
                            <div class="fw-bold">تونس 1542 ب 15</div>
                        </div>
                        <div class="col-md-6 mb-2">
                            <small class="text-muted">تاريخ المخالفة:</small>
                            <div class="fw-bold">15/03/2023</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <small class="text-muted">تاريخ الاستحقاق:</small>
                            <div class="fw-bold">30/04/2023</div>
                        </div>
                        <div class="col-md-6 mb-2">
                            <small class="text-muted">المكان:</small>
                            <div class="fw-bold">طريق تونس - صفاقس</div>
                        </div>
                    </div>
                    <div class="amount-display">120.00 د.ت</div>
                </div>
                
                <!-- نموذج الدفع -->
                <form method="POST" id="paymentForm">
                    <!-- الخطوة 1: طريقة الدفع -->
                    <div class="form-section active" id="step1">
                        <h5 class="fw-bold mb-3">اختر طريقة الدفع</h5>
                        <div class="payment-methods">
                            <div class="payment-method active" data-method="credit_card">
                                <i class="fas fa-credit-card"></i>
                                <div>بطاقة ائتمان</div>
                            </div>
                            <div class="payment-method" data-method="debit_card">
                                <i class="fas fa-credit-card"></i>
                                <div>بطاقة مدى</div>
                            </div>
                            <div class="payment-method" data-method="bank_transfer">
                                <i class="fas fa-university"></i>
                                <div>تحويل بنكي</div>
                            </div>
                        </div>
                        <input type="hidden" name="payment_method" id="payment_method" value="credit_card" required>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <div></div> <!-- عنصر فارغ للمحاذاة -->
                            <button type="button" class="btn btn-primary next-step" data-next="step2">
                                التالي <i class="fas fa-arrow-left ms-2"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- الخطوة 2: معلومات البطاقة -->
                    <div class="form-section" id="step2">
                        <h5 class="fw-bold mb-3">أدخل معلومات البطاقة</h5>
                        
                        <!-- معاينة البطاقة -->
                        <div class="card-preview">
                            <div class="card-chip"></div>
                            <div class="card-number" id="cardPreview">**** **** **** ****</div>
                            <div class="card-details">
                                <div class="card-holder" id="namePreview">اسم حامل البطاقة</div>
                                <div class="card-expiry" id="expiryPreview">MM/YY</div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">اسم حامل البطاقة</label>
                            <input type="text" class="form-control" name="card_holder" id="card_holder" placeholder="الاسم كما هو مدون على البطاقة" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">رقم البطاقة</label>
                            <input type="text" class="form-control" name="card_number" id="card_number" placeholder="1234 5678 9012 3456" maxlength="19" required>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">تاريخ الانتهاء</label>
                                <input type="text" class="form-control" name="expiry_date" id="expiry_date" placeholder="MM/YY" maxlength="5" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">CVV</label>
                                <input type="text" class="form-control" name="cvv" placeholder="123" maxlength="4" required>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-secondary prev-step" data-prev="step1">
                                <i class="fas fa-arrow-right me-2"></i> السابق
                            </button>
                            <button type="button" class="btn btn-primary next-step" data-next="step3">
                                التالي <i class="fas fa-arrow-left ms-2"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- الخطوة 3: تأكيد الدفع -->
                    <div class="form-section" id="step3">
                        <h5 class="fw-bold mb-3">تأكيد عملية الدفع</h5>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>تفاصيل عملية الدفع</h6>
                            <div class="mt-3">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>المبلغ الإجمالي:</span>
                                    <span class="fw-bold">120.00 د.ت</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>رسوم الخدمة:</span>
                                    <span class="fw-bold">2.00 د.ت</span>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>المبلغ المستحق:</span>
                                    <span class="fw-bold text-danger">122.00 د.ت</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="agree_terms" required>
                            <label class="form-check-label" for="agree_terms">
                                أوافق على <a href="#">الشروط والأحكام</a> و <a href="#">سياسة الخصوصية</a>
                            </label>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-secondary prev-step" data-prev="step2">
                                <i class="fas fa-arrow-right me-2"></i> السابق
                            </button>
                            <button type="submit" class="btn btn-pay">
                                <i class="fas fa-lock me-2"></i> تأكيد الدفع
                            </button>
                        </div>
                    </div>
                </form>
                
                <div class="security-notice">
                    <i class="fas fa-shield-alt me-1"></i>
                    جميع معاملاتك محمية ومشفرة بأعلى معايير الأمان
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // اختيار طريقة الدفع
        document.querySelectorAll('.payment-method').forEach(method => {
            method.addEventListener('click', function() {
                document.querySelectorAll('.payment-method').forEach(m => {
                    m.classList.remove('active');
                });
                this.classList.add('active');
                document.getElementById('payment_method').value = this.getAttribute('data-method');
            });
        });

        // تنسيق رقم البطاقة
        document.getElementById('card_number').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formattedValue = value.match(/.{1,4}/g)?.join(' ');
            e.target.value = formattedValue || value;
            
            // تحديث معاينة البطاقة
            document.getElementById('cardPreview').textContent = formattedValue || '**** **** **** ****';
        });

        // تنسيق تاريخ الانتهاء
        document.getElementById('expiry_date').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
            
            // تحديث معاينة البطاقة
            document.getElementById('expiryPreview').textContent = value || 'MM/YY';
        });

        // تحديث اسم حامل البطاقة
        document.getElementById('card_holder').addEventListener('input', function(e) {
            document.getElementById('namePreview').textContent = e.target.value || 'اسم حامل البطاقة';
        });

        // التنقل بين الخطوات
        document.querySelectorAll('.next-step').forEach(button => {
            button.addEventListener('click', function() {
                const currentStep = this.closest('.form-section');
                const nextStepId = this.getAttribute('data-next');
                
                // التحقق من صحة البيانات في الخطوة الحالية
                if (validateStep(currentStep.id)) {
                    currentStep.classList.remove('active');
                    document.getElementById(nextStepId).classList.add('active');
                    updateStepIndicator(nextStepId);
                }
            });
        });

        document.querySelectorAll('.prev-step').forEach(button => {
            button.addEventListener('click', function() {
                const currentStep = this.closest('.form-section');
                const prevStepId = this.getAttribute('data-prev');
                
                currentStep.classList.remove('active');
                document.getElementById(prevStepId).classList.add('active');
                updateStepIndicator(prevStepId);
            });
        });

        // تحديث مؤشر الخطوات
        function updateStepIndicator(stepId) {
            const steps = document.querySelectorAll('.step');
            const stepLines = document.querySelectorAll('.step-line');
            
            steps.forEach(step => step.classList.remove('active'));
            stepLines.forEach(line => line.classList.remove('active'));
            
            if (stepId === 'step1') {
                steps[0].classList.add('active');
            } else if (stepId === 'step2') {
                steps[0].classList.add('active');
                steps[1].classList.add('active');
                stepLines[0].classList.add('active');
            } else if (stepId === 'step3') {
                steps.forEach(step => step.classList.add('active'));
                stepLines.forEach(line => line.classList.add('active'));
            }
        }

        // التحقق من صحة البيانات في كل خطوة
        function validateStep(stepId) {
            if (stepId === 'step2') {
                const cardNumber = document.getElementById('card_number').value.replace(/\s/g, '');
                const expiryDate = document.getElementById('expiry_date').value;
                const cvv = document.querySelector('input[name="cvv"]').value;
                const cardHolder = document.getElementById('card_holder').value;
                
                if (cardNumber.length !== 16) {
                    alert('يرجى إدخال رقم بطاقة صحيح (16 رقم)');
                    return false;
                }
                
                if (!/^\d{2}\/\d{2}$/.test(expiryDate)) {
                    alert('يرجى إدخال تاريخ انتهاء صحيح (MM/YY)');
                    return false;
                }
                
                if (cvv.length < 3 || cvv.length > 4 || !/^\d+$/.test(cvv)) {
                    alert('يرجى إدخال رمز CVV صحيح (3 أو 4 أرقام)');
                    return false;
                }
                
                if (cardHolder.trim().length < 3) {
                    alert('يرجى إدخال اسم حامل البطاقة');
                    return false;
                }
            }
            
            return true;
        }

        // التحقق من صحة النموذج قبل الإرسال
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!document.getElementById('agree_terms').checked) {
                alert('يرجى الموافقة على الشروط والأحكام');
                return;
            }
            
            // إظهار رسالة تحميل
            const submitBtn = document.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>جاري معالجة الدفع...';
            submitBtn.disabled = true;
            
            // محاكاة عملية الدفع
            setTimeout(() => {
                alert('تمت عملية الدفع بنجاح! سيتم توجيهك إلى صفحة الإيصال.');
                // هنا يمكنك إضافة التوجيه إلى صفحة النجاح
                // window.location.href = 'payment_success.php';
            }, 2000);
        });
    </script>
</body>
</html>