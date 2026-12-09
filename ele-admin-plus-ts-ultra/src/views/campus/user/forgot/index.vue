<template>
  <UserAuthLayout>
    <ele-text type="heading" style="font-size: 24px; margin-bottom: 6px">
      找回密码
    </ele-text>
    <div
      style="
        font-size: 13px;
        color: var(--el-text-color-secondary);
        margin-bottom: 22px;
      "
    >
      {{
        isResetMode
          ? '通过邮箱重置链接设置新密码'
          : '输入注册邮箱，系统将发送重置链接到邮箱'
      }}
    </div>
    <!-- 发送重置邮件 -->
    <el-form
      v-if="!isResetMode"
      ref="sendFormRef"
      :model="sendForm"
      :rules="sendRules"
      size="large"
      @submit.prevent=""
      @keyup.enter="submitSend"
    >
      <el-form-item prop="email">
        <el-input
          v-model="sendForm.email"
          clearable
          placeholder="注册邮箱"
          :prefix-icon="MessageOutlined"
        />
      </el-form-item>
      <el-form-item prop="captcha">
        <div class="login-captcha-group">
          <el-input
            v-model="sendForm.captcha"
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
          @click="submitSend"
        >
          发送重置邮件
        </el-button>
      </el-form-item>
    </el-form>

    <!-- 设置新密码（链接携带 token/email 时） -->
    <el-form
      v-else
      ref="resetFormRef"
      :model="resetForm"
      :rules="resetRules"
      size="large"
      @submit.prevent=""
      @keyup.enter="submitReset"
    >
      <el-form-item prop="new_password">
        <el-input
          v-model="resetForm.new_password"
          :type="newPasswordVisible ? 'text' : 'password'"
          placeholder="新密码（不少于6位）"
          :prefix-icon="LockOutlined"
        >
          <template #suffix>
            <span
              style="display: inline-flex; align-items: center; cursor: pointer"
              @click="newPasswordVisible = !newPasswordVisible"
            >
              <component
                :is="newPasswordVisible ? 'IconElHide' : 'IconElView'"
              />
            </span>
          </template>
        </el-input>
      </el-form-item>
      <el-form-item prop="confirm_password">
        <el-input
          v-model="resetForm.confirm_password"
          :type="confirmPasswordVisible ? 'text' : 'password'"
          placeholder="确认新密码"
          :prefix-icon="LockOutlined"
        >
          <template #suffix>
            <span
              style="display: inline-flex; align-items: center; cursor: pointer"
              @click="confirmPasswordVisible = !confirmPasswordVisible"
            >
              <component
                :is="confirmPasswordVisible ? 'IconElHide' : 'IconElView'"
              />
            </span>
          </template>
        </el-input>
      </el-form-item>
      <el-form-item>
        <el-button
          size="large"
          type="primary"
          :loading="loading"
          style="width: 100%"
          @click="submitReset"
        >
          重置密码
        </el-button>
      </el-form-item>
    </el-form>

    <div class="auth-links">
      <router-link to="/user/login">← 返回登录</router-link>
      <router-link to="/login" class="admin-entry">管理员登录 →</router-link>
    </div>
  </UserAuthLayout>
</template>

<script lang="ts" setup>
  import { ref, reactive, computed } from 'vue';
  import { useRoute, useRouter } from 'vue-router';
  import type { FormInstance, FormRules } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import {
    MessageOutlined,
    LockOutlined,
    ProtectOutlined
  } from '@/components/icons';
  import UserAuthLayout from '@/views/campus/user/components/UserAuthLayout.vue';
  import { legacyCall, unwrap } from '@/api/campus/http';

  const route = useRoute();
  const router = useRouter();
  const loading = ref(false);
  const newPasswordVisible = ref(false);
  const confirmPasswordVisible = ref(false);

  const token = computed(() => String(route.query.token ?? ''));
  const email = computed(() => String(route.query.email ?? ''));
  const isResetMode = computed(() => !!token.value && !!email.value);

  const sendFormRef = ref<FormInstance | null>(null);
  const sendForm = reactive({ email: '', captcha: '' });
  const sendRules: FormRules = {
    email: [
      { required: true, message: '请输入邮箱', trigger: 'blur' },
      { type: 'email', message: '邮箱格式不正确', trigger: 'blur' }
    ],
    captcha: [{ required: true, message: '请输入验证码', trigger: 'blur' }]
  };

  const resetFormRef = ref<FormInstance | null>(null);
  const resetForm = reactive({ new_password: '', confirm_password: '' });
  const resetRules: FormRules = {
    new_password: [
      { required: true, message: '请输入新密码', trigger: 'blur' },
      { min: 6, message: '密码长度不能少于6位', trigger: 'blur' }
    ],
    confirm_password: [
      { required: true, message: '请确认新密码', trigger: 'blur' }
    ]
  };

  const captchaUrl = ref('/php/server-submit/captcha.php');

  function refreshCaptcha() {
    captchaUrl.value = `/php/server-submit/captcha.php?t=${Date.now()}`;
  }

  async function submitSend() {
    const valid = await sendFormRef.value?.validate?.().catch(() => false);
    if (!valid) {
      return;
    }
    loading.value = true;
    try {
      await unwrap(
        legacyCall('user', 'forgot_password', { data: { ...sendForm } })
      );
      EleMessage.success({ message: '重置邮件已发送，请查收', plain: true });
      sendForm.captcha = '';
      refreshCaptcha();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
      sendForm.captcha = '';
      refreshCaptcha();
    } finally {
      loading.value = false;
    }
  }

  async function submitReset() {
    const valid = await resetFormRef.value?.validate?.().catch(() => false);
    if (!valid) {
      return;
    }
    if (resetForm.new_password !== resetForm.confirm_password) {
      EleMessage.error({ message: '两次输入的密码不一致', plain: true });
      return;
    }
    loading.value = true;
    try {
      await unwrap(
        legacyCall('user', 'reset_password', {
          data: {
            token: token.value,
            email: email.value,
            new_password: resetForm.new_password,
            confirm_password: resetForm.confirm_password
          }
        })
      );
      EleMessage.success({ message: '密码重置成功，请登录', plain: true });
      router.push('/user/login');
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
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
