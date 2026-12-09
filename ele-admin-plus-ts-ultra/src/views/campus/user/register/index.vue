<template>
  <UserAuthLayout>
    <ele-text type="heading" style="font-size: 24px; margin-bottom: 6px">
      用户注册
    </ele-text>
    <div
      style="
        font-size: 13px;
        color: var(--el-text-color-secondary);
        margin-bottom: 22px;
      "
    >
      注册后需通过邮箱验证方可登录
    </div>
    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      size="large"
      @submit.prevent=""
      @keyup.enter="submit"
    >
      <el-form-item prop="username">
        <el-input
          v-model="form.username"
          clearable
          placeholder="用户名（字母/数字/下划线，4-20位）"
          :prefix-icon="UserOutlined"
        />
      </el-form-item>
      <el-form-item prop="password">
        <el-input
          v-model="form.password"
          :type="passwordVisible ? 'text' : 'password'"
          placeholder="密码（不少于6位）"
          :prefix-icon="LockOutlined"
        >
          <template #suffix>
            <span
              style="display: inline-flex; align-items: center; cursor: pointer"
              @click="passwordVisible = !passwordVisible"
            >
              <component :is="passwordVisible ? 'IconElHide' : 'IconElView'" />
            </span>
          </template>
        </el-input>
      </el-form-item>
      <el-form-item prop="email">
        <el-input
          v-model="form.email"
          clearable
          placeholder="邮箱"
          :prefix-icon="MessageOutlined"
        />
      </el-form-item>
      <el-form-item prop="qq">
        <el-input
          v-model="form.qq"
          clearable
          placeholder="QQ号（可选）"
          :prefix-icon="QqFilled"
        />
      </el-form-item>
      <el-form-item prop="captcha">
        <div class="login-captcha-group">
          <el-input
            v-model="form.captcha"
            clearable
            placeholder="验证码"
            :prefix-icon="ProtectOutlined"
          />
          <div class="login-captcha" @click="refreshCaptcha">
            <img :src="captchaUrl" alt="验证码" />
          </div>
        </div>
      </el-form-item>
      <el-form-item>
        <el-button
          size="large"
          type="primary"
          :loading="loading"
          style="width: 100%"
          @click="submit"
        >
          注册
        </el-button>
      </el-form-item>
    </el-form>
    <div class="auth-links">
      <span>
        已有账号？
        <router-link to="/user/login">去登录</router-link>
      </span>
      <router-link to="/login" class="admin-entry">管理员登录 →</router-link>
    </div>
  </UserAuthLayout>
</template>

<script lang="ts" setup>
  import { ref, reactive } from 'vue';
  import { useRouter } from 'vue-router';
  import type { FormInstance, FormRules } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import {
    UserOutlined,
    LockOutlined,
    MessageOutlined,
    QqFilled,
    ProtectOutlined
  } from '@/components/icons';
  import UserAuthLayout from '@/views/campus/user/components/UserAuthLayout.vue';
  import { legacyCall, unwrap } from '@/api/campus/http';

  const router = useRouter();
  const formRef = ref<FormInstance | null>(null);
  const loading = ref(false);
  const passwordVisible = ref(false);

  const form = reactive({
    username: '',
    password: '',
    email: '',
    qq: '',
    captcha: ''
  });

  const rules: FormRules = {
    username: [{ required: true, message: '请输入用户名', trigger: 'blur' }],
    password: [
      { required: true, message: '请输入密码', trigger: 'blur' },
      { min: 6, message: '密码长度不能少于6位', trigger: 'blur' }
    ],
    email: [
      { required: true, message: '请输入邮箱', trigger: 'blur' },
      { type: 'email', message: '邮箱格式不正确', trigger: 'blur' }
    ],
    captcha: [{ required: true, message: '请输入验证码', trigger: 'blur' }]
  };

  const captchaUrl = ref('/php/server-submit/captcha.php');

  function refreshCaptcha() {
    captchaUrl.value = `/php/server-submit/captcha.php?t=${Date.now()}`;
  }

  async function submit() {
    const valid = await formRef.value?.validate?.().catch(() => false);
    if (!valid) {
      return;
    }
    loading.value = true;
    try {
      await unwrap(legacyCall('user', 'register', { data: { ...form } }));
      EleMessage.success({
        message: '注册成功，请查看邮箱完成验证',
        plain: true
      });
      router.push('/user/login');
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
      form.captcha = '';
      refreshCaptcha();
    } finally {
      loading.value = false;
    }
  }
</script>

<style lang="scss" scoped>
  .auth-links {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 13px;
    color: var(--el-text-color-secondary);

    a {
      color: var(--el-color-primary);
      text-decoration: none;
    }

    .admin-entry {
      color: var(--el-text-color-secondary);

      &:hover {
        color: var(--el-color-primary);
      }
    }
  }
</style>
