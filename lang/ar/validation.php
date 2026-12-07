<?php

return [
    'required' => 'حقل :attribute مطلوب.',
    'email' => 'يجب أن يكون :attribute بريدا إلكترونيا صحيحا.',
    'unique' => ':attribute مستخدم من قبل.',
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'string' => 'يجب أن يكون :attribute نصا.',
    'max' => ['string' => 'يجب ألا يزيد :attribute عن :max حرفا.'],
    'min' => ['string' => 'يجب ألا يقل :attribute عن :min أحرف.'],
    'password' => [
        'letters' => 'يجب أن تحتوي :attribute على حرف واحد على الأقل.',
        'numbers' => 'يجب أن تحتوي :attribute على رقم واحد على الأقل.',
    ],
    'attributes' => [
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'password' => 'كلمة المرور',
    ],
];
