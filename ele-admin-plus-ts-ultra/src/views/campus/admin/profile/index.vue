<template>
  <ele-page hide-footer>
    <ele-card :body-style="{ padding: '16px' }">
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        :label-position="mobile ? 'top' : 'right'"
        :label-width="mobile ? void 0 : '110px'"
        @submit.prevent=""
      >
        <el-row :gutter="16">
          <el-col :xs="24" :sm="24" :md="12">
            <el-form-item label="账号">
              <el-input :model-value="loginUser.username" readonly />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="24" :md="12">
            <el-form-item label="昵称">
              <el-input
                v-model="form.nickname"
                clearable
                placeholder="请输入昵称"
              />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="24" :md="12">
            <el-form-item label="QQ号" prop="qq">
              <el-input
                v-model="form.qq"
                clearable
                placeholder="请输入 QQ 号"
                maxlength="20"
              />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="24" :md="12">
            <el-form-item label="角色">
              <el-input :model-value="roleText" readonly />
            </el-form-item>
          </el-col>
        </el-row>
        <div class="profile-actions">
          <el-button
            :icon="RefreshLeft"
            class="ele-btn-icon"
            :loading="loading"
            @click="load"
          >
            重新加载
          </el-button>
          <el-button
            type="primary"
            :icon="Check"
            class="ele-btn-icon"
            :loading="saving"
            @click="handleSave"
          >
            保存资料
          </el-button>
        </div>
      </el-form>
    </ele-card>

    <ele-card :body-style="{ padding: '16px' }">
      <template #header>修改密码</template>
      <el-form
        ref="pwdRef"
        :model="pwd"
        :rules="pwdRules"
        :label-position="mobile ? 'top' : 'right'"
        :label-width="mobile ? void 0 : '110px'"
        @submit.prevent=""
      >
        <el-row :gutter="16">
          <el-col :xs="24" :sm="24" :md="12">
            <el-form-item label="旧密码" prop="oldPassword">
              <el-input
                v-model="pwd.oldPassword"
                type="password"
                show-password
                clearable
                placeholder="请输入旧密码"
              />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="24" :md="12">
            <el-form-item label="新密码" prop="password">
              <el-input
                v-model="pwd.password"
                type="password"
                show-password
                clearable
                placeholder="5-18 位非空白字符"
              />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="24" :md="12">
            <el-form-item label="确认密码" prop="password2">
              <el-input
                v-model="pwd.password2"
                type="password"
                show-password
                clearable
                placeholder="请再次输入新密码"
              />
            </el-form-item>
          </el-col>
        </el-row>
        <div class="profile-actions">
          <el-button
            type="primary"
            :icon="Lock"
            class="ele-btn-icon"
            :loading="pwdSaving"
            @click="handlePassword"
          >
            修改密码
          </el-button>
        </div>
      </el-form>
    </ele-card>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref, reactive, computed, onMounted } from 'vue';
  import type { FormInstance, FormRules } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import { RefreshLeft, Check, Lock } from '@element-plus/icons-vue';
  import { useMobile } from '@/utils/use-mobile';
  import { useUserStore } from '@/store/modules/user';
  import { updatePassword, updateUserInfo } from '@/api/layout';

  defineOptions({ name: 'AdminProfile' });

  const { mobile } = useMobile();
  const userStore = useUserStore();

  const loginUser = computed(() => userStore.info ?? {});
  const roleText = computed(
    () =>
      (loginUser.value.roles ?? [])
        .map((r: any) => (r.roleCode === 'admin' ? '超级管理员' : '管理员'))
        .join('、') || '管理员'
  );

  const loading = ref(false);
  const saving = ref(false);
  const formRef = ref<FormInstance | null>(null);
  const form = reactive({ nickname: '', qq: '' });

  const rules: FormRules = {
    qq: [{ pattern: /^\d{5,12}$/, message: 'QQ 号格式不正确', trigger: 'blur' }]
  };

  const pwdRef = ref<FormInstance | null>(null);
  const pwdSaving = ref(false);
  const pwd = reactive({ oldPassword: '', password: '', password2: '' });

  const pwdRules: FormRules = {
    oldPassword: [{ required: true, message: '请输入旧密码', trigger: 'blur' }],
    password: [
      { required: true, message: '请输入新密码', trigger: 'blur' },
      {
        pattern: /^[\S]{5,18}$/,
        message: '密码必须为 5-18 位非空白字符',
        trigger: 'blur'
      }
    ],
    password2: [
      { required: true, message: '请再次输入新密码', trigger: 'blur' },
      {
        validator: (_rule: any, value: string, callback: any) => {
          if (value && value !== pwd.password) {
            callback(new Error('两次输入密码不一致'));
          } else {
            callback();
          }
        },
        trigger: 'blur'
      }
    ]
  };

  function load() {
    form.nickname = loginUser.value.nickname ?? '';
    form.qq = (loginUser.value as any).phone ?? '';
  }

  async function handleSave() {
    const valid = await formRef.value?.validate?.().catch(() => false);
    if (!valid) return;
    saving.value = true;
    try {
      const data = await updateUserInfo({
        nickname: form.nickname,
        phone: form.qq
      } as any);
      userStore.setInfo({ ...loginUser.value, ...data });
      EleMessage.success({ message: '保存成功', plain: true });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      saving.value = false;
    }
  }

  async function handlePassword() {
    const valid = await pwdRef.value?.validate?.().catch(() => false);
    if (!valid) return;
    pwdSaving.value = true;
    try {
      const msg = await updatePassword({
        oldPassword: pwd.oldPassword,
        password: pwd.password
      });
      EleMessage.success({ message: msg || '修改成功', plain: true });
      pwd.oldPassword = '';
      pwd.password = '';
      pwd.password2 = '';
      pwdRef.value?.clearValidate?.();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      pwdSaving.value = false;
    }
  }

  onMounted(load);
</script>

<style lang="scss" scoped>
  .profile-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 8px;
    padding-top: 8px;
  }
</style>
